<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);

    $this->seed(AdminCatalogSeeder::class);
    $this->seed(StockMovementsSeeder::class);

    $this->company = Company::factory()->create();
    $this->user = User::factory()->create();
    Role::findOrCreate('Super Admin');
    $this->user->assignRole('Super Admin');
    actingWithCompany($this->user, $this->company);

    $this->unit = Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($this->unit);

    expect(Unit::query()->where('is_default', true)->count())->toBe(1)
        ->and($this->unit->fresh()->is_default)->toBeTrue();
    $this->product = Product::factory()->create([
        'company_id' => $this->company->id,
        'stock_management' => true,
    ]);
    $this->store = Store::factory()->create(['company_id' => $this->company->id]);
    $this->em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $this->sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();
    $this->ta = StockMovement::query()->where('acronym', 'TA')->firstOrFail();
    $this->di = StockMovement::query()->where('acronym', 'DI')->firstOrFail();
});

function recordStock(array $overrides = []): Stock
{
    return app(RecordStock::class)->handle(array_merge([
        'product_id' => test()->product->id,
        'store_id' => test()->store->id,
        'stock_movement_id' => test()->em->id,
        'qty' => '1',
    ], $overrides));
}

it('migración stocks no tiene deleted_at y qty/result son decimal', function () {
    expect(Schema::hasColumn('stocks', 'deleted_at'))->toBeFalse()
        ->and(Schema::hasColumn('stocks', 'company_id'))->toBeTrue()
        ->and(Schema::hasColumn('stocks', 'store_bin_id'))->toBeTrue();
});

it('el modelo Stock no usa SoftDeletes', function () {
    expect(in_array(SoftDeletes::class, class_uses_recursive(Stock::class), true))
        ->toBeFalse();
});

it('apunta entrada, guarda saldo y snapshot de unidad default', function () {
    $line = recordStock(['qty' => '2.5']);

    expect($line->qty)->toBe('2.500')
        ->and($line->result)->toBe('2.500')
        ->and($line->store_bin_id)->toBeNull()
        ->and($line->unit_id)->toBe($this->unit->id)
        ->and($line->company_id)->toBe($this->company->id)
        ->and($line->created_by)->toBe($this->user->id);
});

it('salida puede dejar saldo negativo', function () {
    recordStock(['qty' => '10']);
    $line = recordStock([
        'stock_movement_id' => $this->sm->id,
        'qty' => '12',
    ]);

    expect($line->result)->toBe('-2.000')
        ->and($line->stock_movement_id)->toBe($this->sm->id);
});

it('devolución interna suma al saldo', function () {
    recordStock(['qty' => '3']);
    $line = recordStock([
        'stock_movement_id' => $this->di->id,
        'qty' => '2',
    ]);

    expect($line->result)->toBe('5.000')
        ->and($this->di->sign)->toBe(StockMovementSign::InternalReturn);
});

it('rechaza cantidad no positiva', function () {
    recordStock(['qty' => '0']);
})->throws(ValidationException::class);

it('rechaza producto sin stock_management', function () {
    $this->product->forceFill(['stock_management' => false])->save();

    recordStock();
})->throws(ValidationException::class);

it('rechaza tipo Inactive y traspaso x', function () {
    $this->em->forceFill(['status' => 'inactive'])->save();

    expect(fn () => recordStock())->toThrow(ValidationException::class);

    $this->em->forceFill(['status' => 'active'])->save();

    expect(fn () => recordStock(['stock_movement_id' => $this->ta->id]))
        ->toThrow(ValidationException::class)
        ->and(Stock::query()->count())->toBe(0);
});

it('rechaza almacén Inactive', function () {
    $this->store->forceFill(['status' => 'inactive'])->save();

    recordStock();
})->throws(ValidationException::class);

it('almacén sin mapa rechaza hueco informado', function () {
    $zone = StoreZone::factory()->create([
        'store_id' => Store::factory()->hasMap()->create(['company_id' => $this->company->id])->id,
    ]);
    $bin = StoreBin::factory()->create(['store_zone_id' => $zone->id]);

    recordStock(['store_bin_id' => $bin->id]);
})->throws(ValidationException::class);

it('rechaza un hueco de otro almacén con mapa', function () {
    $store = Store::factory()->hasMap()->create(['company_id' => $this->company->id]);
    $otherStore = Store::factory()->hasMap()->create(['company_id' => $this->company->id]);
    $zone = StoreZone::factory()->create(['store_id' => $otherStore->id, 'company_id' => $this->company->id]);
    $foreignBin = StoreBin::factory()->create(['store_zone_id' => $zone->id]);

    expect(fn () => recordStock(['store_id' => $store->id, 'store_bin_id' => $foreignBin->id]))
        ->toThrow(ValidationException::class, __('kardex_hueco_no_de_este_almacen'));

    expect(Stock::query()->count())->toBe(0);
});

it('almacén con mapa exige hueco Active del mismo store', function () {
    $store = Store::factory()->hasMap()->create(['company_id' => $this->company->id]);
    $zone = StoreZone::factory()->create(['store_id' => $store->id, 'company_id' => $this->company->id]);
    $bin = StoreBin::factory()->create(['store_zone_id' => $zone->id]);
    $inactive = StoreBin::factory()->create([
        'store_zone_id' => $zone->id,
        'status' => StoreBinStatus::Inactive,
    ]);

    expect(fn () => recordStock(['store_id' => $store->id]))->toThrow(ValidationException::class);
    expect(fn () => recordStock(['store_id' => $store->id, 'store_bin_id' => $inactive->id]))
        ->toThrow(ValidationException::class);

    $line = recordStock(['store_id' => $store->id, 'store_bin_id' => $bin->id]);

    expect($line->store_bin_id)->toBe($bin->id)
        ->and($line->store_id)->toBe($store->id);
});

it('usa la unidad base del producto si tiene unidades adoptadas', function () {
    $base = Unit::factory()->create(['name' => 'Kilo base']);
    $this->product->units()->attach($base->id, [
        'is_default' => true,
        'is_base' => true,
        'factor_to_base' => 1,
    ]);

    $line = recordStock();

    expect($line->unit_id)->toBe($base->id);
});

it('rechaza si no hay Unit default Active', function () {
    Unit::query()->update(['is_default' => false]);

    expect(fn () => recordStock())->toThrow(
        ValidationException::class,
        __('kardex_unidad_default_ausente'),
    );
    expect(Stock::query()->count())->toBe(0);
});

it('rechaza si hay más de una Unit default Active y luego SetDefaultUnit rehabilita el alta', function () {
    Unit::factory()->default()->create();

    expect(Unit::query()->where('is_default', true)->count())->toBeGreaterThan(1);
    expect(fn () => recordStock())->toThrow(
        ValidationException::class,
        __('kardex_unidad_default_ambigua'),
    );
    expect(Stock::query()->count())->toBe(0);

    app(SetDefaultUnit::class)->handle($this->unit);

    $line = recordStock();

    expect($line->unit_id)->toBe($this->unit->id)
        ->and(Stock::query()->count())->toBe(1);
});

it('R-TEN-05 no apunta ni lee líneas de otra company', function () {
    $line = recordStock();

    $other = Company::factory()->create();
    $foreignProduct = Product::factory()->create([
        'company_id' => $other->id,
        'stock_management' => true,
    ]);
    $foreignStore = Store::factory()->create(['company_id' => $other->id]);

    expect(fn () => recordStock([
        'product_id' => $foreignProduct->id,
        'store_id' => $foreignStore->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => recordStock([
        'product_id' => $this->product->id,
        'store_id' => $foreignStore->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => recordStock([
        'product_id' => $foreignProduct->id,
        'store_id' => $this->store->id,
    ]))->toThrow(ValidationException::class);

    actingWithCompany($this->user, $other);

    expect(Stock::query()->whereKey($line->id)->exists())->toBeFalse()
        ->and(Stock::query()->count())->toBe(0);
});

it('no expone rutas ni UI de kardex en Stocks', function () {
    $uris = collect(Route::getRoutes())
        ->map(fn ($route) => $route->uri())
        ->filter(fn (string $uri) => str_starts_with($uri, 'admin/stocks'));

    expect($uris->contains(fn (string $uri) => str_contains($uri, 'kardex') || str_contains($uri, 'stock-movements')))
        ->toBeFalse()
        ->and(Route::has('stocks.kardex.index'))->toBeFalse()
        ->and(Route::has('stocks.stocks.index'))->toBeFalse();

    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Index.tsx'));
    $edit = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Edit.tsx'));

    expect($index)->not->toContain('kardex')
        ->and($edit)->not->toContain('kardex');
});

it('no hay StockTotal ni persistencia de signo x', function () {
    expect(class_exists(StockTotal::class))->toBeFalse();

    expect(fn () => recordStock(['stock_movement_id' => $this->ta->id]))
        ->toThrow(ValidationException::class);

    expect(Stock::query()->count())->toBe(0);
});
