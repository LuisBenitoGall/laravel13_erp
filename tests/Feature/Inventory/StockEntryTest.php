<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Actions\TransferStock;
use App\Domains\Inventory\Enums\StockOperation;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StockBalance;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function stockEntrySetup(): array
{
    test()->seed(AdminCatalogSeeder::class);
    test()->seed(StockMovementsSeeder::class);

    $company = Company::factory()->create();
    $user = User::factory()->create();
    Role::findOrCreate('Super Admin');
    $user->assignRole('Super Admin');
    actingWithCompany($user, $company);

    $unit = Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($unit);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'name' => 'Tornillo alta',
    ]);
    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave alta',
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();
    $ta = StockMovement::query()->where('acronym', 'TA')->firstOrFail();
    $di = StockMovement::query()->where('acronym', 'DI')->firstOrFail();

    return compact('company', 'user', 'unit', 'product', 'store', 'em', 'sm', 'ta', 'di');
}

function stockEntryHttpSetup(): array
{
    $ctx = stockEntrySetup();
    actingInventoryUser($ctx['company']);

    return $ctx;
}

it('migración stocks.operation queda s o r y stock_totals unique sin soft delete', function () {
    expect(Schema::hasColumn('stocks', 'operation'))->toBeTrue()
        ->and(Schema::hasTable('stock_totals'))->toBeTrue()
        ->and(Schema::hasColumn('stock_totals', 'deleted_at'))->toBeFalse()
        ->and(Schema::hasColumn('stock_totals', 'total'))->toBeTrue()
        ->and(Schema::hasColumn('stock_totals', 'created_by'))->toBeTrue();

    $ctx = stockEntrySetup();

    $entry = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);
    $exit = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '1',
    ]);
    $internal = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['di']->id,
        'qty' => '2',
    ]);

    expect($entry->operation)->toBe(StockOperation::Sum)
        ->and($exit->operation)->toBe(StockOperation::Subtract)
        ->and($internal->operation)->toBe(StockOperation::Sum);

    $total = StockTotal::query()
        ->where('product_id', $ctx['product']->id)
        ->where('store_id', $ctx['store']->id)
        ->firstOrFail();

    expect($total->total)->toBe('5.000')
        ->and(in_array(SoftDeletes::class, class_uses_recursive(StockTotal::class), true))->toBeFalse();

    expect(fn () => StockTotal::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'total' => '1.000',
    ]))->toThrow(QueryException::class);
});

it('el backfill de operation deja líneas previas en s o r según el signo', function () {
    $ctx = stockEntrySetup();

    $entry = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);
    $exit = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '1',
    ]);
    $internal = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['di']->id,
        'qty' => '2',
    ]);

    Schema::table('stocks', function ($table): void {
        $table->dropColumn('operation');
    });

    $migration = require database_path('migrations/2026_12_25_080349_add_operation_to_stocks_table.php');
    $migration->up();

    expect($entry->fresh()->operation)->toBe(StockOperation::Sum)
        ->and($exit->fresh()->operation)->toBe(StockOperation::Subtract)
        ->and($internal->fresh()->operation)->toBe(StockOperation::Sum);
});

it('el backfill de StockTotal toma el último result de cada producto y almacén', function () {
    $ctx = stockEntrySetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '9',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '2',
    ]);

    Schema::drop('stock_totals');

    $migration = require database_path('migrations/2026_12_25_080351_create_stock_totals_table.php');
    $migration->up();

    expect(StockTotal::query()->where('product_id', $ctx['product']->id)->value('total'))->toBe('7.000');
});

it('R-TEN-05 aísla StockTotal entre companies', function () {
    $ctx = stockEntrySetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);

    $owned = StockTotal::query()->firstOrFail();

    $other = Company::factory()->create();
    actingWithCompany($ctx['user'], $other);
    $foreignProduct = Product::factory()->create([
        'company_id' => $other->id,
        'stock_management' => true,
    ]);
    $foreignStore = Store::factory()->create(['company_id' => $other->id]);
    app(SetDefaultUnit::class)->handle(Unit::factory()->create());
    app(RecordStock::class)->handle([
        'product_id' => $foreignProduct->id,
        'store_id' => $foreignStore->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '8',
    ]);

    actingWithCompany($ctx['user'], $ctx['company']);

    expect(StockTotal::query()->count())->toBe(1)
        ->and(StockTotal::query()->whereKey($owned->id)->exists())->toBeTrue()
        ->and(StockTotal::query()->where('product_id', $foreignProduct->id)->exists())->toBeFalse();
});

it('RecordStock actualiza StockTotal y rechaza x', function () {
    $ctx = stockEntrySetup();

    $line = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '6',
    ]);

    $total = StockTotal::query()
        ->where('product_id', $ctx['product']->id)
        ->where('store_id', $ctx['store']->id)
        ->firstOrFail();

    expect($total->total)->toBe($line->result)
        ->and($line->operation)->toBe(StockOperation::Sum);

    expect(fn () => app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '1',
    ]))->toThrow(ValidationException::class);
});

it('TransferStock resta origen, suma destino y permite negativo en origen', function () {
    $ctx = stockEntrySetup();
    $destination = Store::factory()->create(['company_id' => $ctx['company']->id]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ]);

    $moved = app(TransferStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '5',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $destination->id,
    ]);

    expect($moved['origin']->operation)->toBe(StockOperation::Subtract)
        ->and($moved['destination']->operation)->toBe(StockOperation::Sum)
        ->and($moved['origin']->result)->toBe('-3.000')
        ->and($moved['destination']->result)->toBe('5.000')
        ->and($moved['origin']->stock_movement_id)->toBe($ctx['ta']->id)
        ->and($moved['destination']->stock_movement_id)->toBe($ctx['ta']->id);

    expect(StockTotal::query()->where('store_id', $ctx['store']->id)->value('total'))->toBe('-3.000')
        ->and(StockTotal::query()->where('store_id', $destination->id)->value('total'))->toBe('5.000');

    expect(fn () => app(TransferStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '1',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $ctx['store']->id,
    ]))->toThrow(ValidationException::class);
});

it('traspaso con mapa exige celda de cada almacén y cuadra saldo de celda', function () {
    $ctx = stockEntrySetup();
    $origin = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $destination = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $originZone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $origin->id,
    ]);
    $destinationZone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $destination->id,
    ]);
    $originBin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $origin->id,
        'store_zone_id' => $originZone->id,
    ]);
    $destinationBin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $destination->id,
        'store_zone_id' => $destinationZone->id,
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $origin->id,
        'store_bin_id' => $originBin->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '7',
    ]);

    app(TransferStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '3',
        'origin_store_id' => $origin->id,
        'destination_store_id' => $destination->id,
        'origin_store_bin_id' => $originBin->id,
        'destination_store_bin_id' => $destinationBin->id,
    ]);

    $balance = app(StockBalance::class);

    expect($balance->binProductBalance($ctx['product']->id, $origin->id, $originBin->id))->toBe('4.000')
        ->and($balance->binProductBalance($ctx['product']->id, $destination->id, $destinationBin->id))->toBe('3.000')
        ->and($balance->storeBalance($ctx['product']->id, $origin->id))->toBe('4.000')
        ->and($balance->storeBalance($ctx['product']->id, $destination->id))->toBe('3.000')
        ->and(StockTotal::query()->where('store_id', $origin->id)->value('total'))->toBe('4.000')
        ->and(StockTotal::query()->where('store_id', $destination->id)->value('total'))->toBe('3.000');
});

it('expone alta bajo /admin/stocks/inventory y no pantalla de StockTotal', function () {
    expect(route('stocks.inventory.movements', absolute: false))->toBe('/admin/stocks/inventory/movements')
        ->and(route('stocks.inventory.store', absolute: false))->toBe('/admin/stocks/inventory')
        ->and(Route::has('stocks.inventory.create'))->toBeFalse()
        ->and(Route::has('stocks.stock-totals.index'))->toBeFalse();

    $uris = collect(Route::getRoutes())->map(fn ($route) => $route->uri());

    expect($uris->contains(fn (string $uri) => str_contains($uri, 'stock-total') || str_contains($uri, 'stock_total')))
        ->toBeFalse();
});

it('guest con inventory.view no abre el alta', function () {
    $ctx = stockEntryHttpSetup();
    actingInventoryUser($ctx['company'], ['stocks.access', 'inventory.view']);

    $this->get(route('stocks.inventory.movements'))->assertForbidden();
    $this->getJson(route('stocks.inventory.bins', $ctx['store']))->assertForbidden();
    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertForbidden();
});

it('redirige el alta a login si no hay sesión', function () {
    $ctx = stockEntryHttpSetup();
    auth()->logout();

    $this->get(route('stocks.inventory.movements'))->assertRedirect(route('login'));
    $this->post(route('stocks.inventory.store'), [])->assertRedirect(route('login'));
    $this->getJson(route('stocks.inventory.bins', $ctx['store']))->assertUnauthorized();
});

dataset('inventory entry routes', [
    'movements' => ['get', 'stocks.inventory.movements', false],
    'store' => ['post', 'stocks.inventory.store', false],
    'bins' => ['get', 'stocks.inventory.bins', true],
]);

function inventoryEntryUrl(string $route, bool $needsStore, Company $company): string
{
    if (! $needsStore) {
        return route($route);
    }

    $store = Store::factory()->create(['company_id' => $company->id]);

    return route($route, $store);
}

it('V-21 bloquea el alta si stocks no está autorizado', function (string $method, string $route, bool $needsStore) {
    ensureStocksCatalog();
    $company = Company::factory()->create();
    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(inventoryPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->{$method}(inventoryEntryUrl($route, $needsStore, $company))->assertForbidden();
})->with('inventory entry routes');

it('V-21 bloquea el alta si stocks está Inactive', function (string $method, string $route, bool $needsStore) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    Module::query()->where('slug', 'stocks')->update(['status' => ModuleStatus::Inactive]);

    $this->{$method}(inventoryEntryUrl($route, $needsStore, $company))->assertForbidden();
})->with('inventory entry routes');

it('V-21 niega el alta sin inventory.create', function (string $method, string $route, bool $needsStore) {
    $company = Company::factory()->create();
    $user = actingInventoryUser($company);
    $user->revokePermissionTo('inventory.create');
    $user->unsetRelation('permissions');

    $this->{$method}(inventoryEntryUrl($route, $needsStore, $company))->assertForbidden();
})->with('inventory entry routes');

it('V-21 permite el alta con capas y permiso', function (string $method, string $route, bool $needsStore) {
    $ctx = stockEntryHttpSetup();

    if ($route === 'stocks.inventory.store') {
        $this->post(route($route), [
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
            'stock_movement_id' => $ctx['em']->id,
            'qty' => '1',
        ])->assertRedirect(route('stocks.inventory.movements', [
            'product' => $ctx['product']->id,
            'store' => $ctx['store']->id,
            'movement' => $ctx['em']->id,
        ]));

        return;
    }

    $url = $needsStore ? route($route, $ctx['store']) : route($route);
    $this->{$method}($url)->assertOk();
})->with('inventory entry routes');

it('V-21 bloquea el alta si stocks está apagado para la company', function (string $method, string $route, bool $needsStore) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    app(DisableModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->{$method}(inventoryEntryUrl($route, $needsStore, $company))->assertForbidden();
})->with('inventory entry routes');

it('el puesto lista tipos Active y bins Active', function () {
    $ctx = stockEntryHttpSetup();

    Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => false,
        'name' => 'Sin stock',
    ]);
    Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'status' => StoreStatus::Inactive,
        'name' => 'Cerrado',
    ]);
    $ctx['sm']->forceFill(['status' => StockMovementStatus::Inactive])->save();

    $this->get(route('stocks.inventory.movements', ['product' => $ctx['product']->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Movements')
            ->where('product.id', $ctx['product']->id)
            ->where('product.unit_name', $ctx['unit']->name)
            ->has('movements', 3)
            ->where('stores.0.id', $ctx['store']->id)
            ->missing('observations'));

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
        'code' => 'A-01',
    ]);

    $this->getJson(route('stocks.inventory.bins', $mapped))
        ->assertOk()
        ->assertJsonPath('data.0.id', $bin->id)
        ->assertJsonPath('data.0.code', 'A-01');

    StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
        'code' => 'A-02',
        'status' => StoreBinStatus::Inactive,
    ]);

    $this->getJson(route('stocks.inventory.bins', $mapped))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('valida producto, cantidad, almacén, celda y traspaso en el POST', function () {
    $ctx = stockEntryHttpSetup();
    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $noStock = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => false,
    ]);
    $inactive = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'status' => StoreStatus::Inactive,
    ]);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $noStock->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertSessionHasErrors('product_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '0',
    ])->assertSessionHasErrors('qty');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $inactive->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertSessionHasErrors('store_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertSessionHasErrors('store_bin_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '1',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $ctx['store']->id,
    ])->assertSessionHasErrors('destination_store_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'observations' => 'no',
    ])->assertSessionHasErrors('observations');

    $ctx['em']->forceFill(['status' => StockMovementStatus::Inactive])->save();

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertSessionHasErrors('stock_movement_id');

    expect(Stock::query()->count())->toBe(0);
});

it('POST de entrada y DI permanece en el puesto y el primer saldo aparece', function () {
    $ctx = stockEntryHttpSetup();

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['em']->id,
    ]))
        ->assertSessionHas('success', __('inventario_movimiento_creado'));

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['di']->id,
        'qty' => '1',
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['di']->id,
    ]));

    $rows = $this->getJson(route('stocks.inventory.table'))->assertOk()->json('data');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['product_id'])->toBe($ctx['product']->id)
        ->and($rows[0]['quantity'])->toBe('5.000')
        ->and(StockTotal::query()->where('product_id', $ctx['product']->id)->value('total'))->toBe('5.000');
});

it('POST de traspaso mueve existencias entre almacenes distintos', function () {
    $ctx = stockEntryHttpSetup();
    $destination = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave destino',
    ]);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '6',
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['em']->id,
    ]));

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '2',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $destination->id,
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['ta']->id,
    ]));

    $rows = collect($this->getJson(route('stocks.inventory.table'))->assertOk()->json('data'))
        ->keyBy('store_id');

    expect($rows[$ctx['store']->id]['quantity'])->toBe('4.000')
        ->and($rows[$destination->id]['quantity'])->toBe('2.000');
});

it('tras un movimiento a saldo 0 el producto sigue en el Index', function () {
    $ctx = stockEntryHttpSetup();

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['em']->id,
    ]));

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '3',
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['sm']->id,
    ]));

    $rows = $this->getJson(route('stocks.inventory.table'))->assertOk()->json('data');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['product_id'])->toBe($ctx['product']->id)
        ->and($rows[0]['quantity'])->toBe('0.000');
});

it('POST de traspaso con mapa exige ambas celdas y mueve el saldo de cada una', function () {
    $ctx = stockEntryHttpSetup();
    $origin = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $destination = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $originZone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $origin->id,
    ]);
    $destinationZone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $destination->id,
    ]);
    $originBin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $origin->id,
        'store_zone_id' => $originZone->id,
    ]);
    $destinationBin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $destination->id,
        'store_zone_id' => $destinationZone->id,
    ]);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $origin->id,
        'store_bin_id' => $originBin->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '5',
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $origin->id,
        'movement' => $ctx['em']->id,
        'bin' => $originBin->id,
    ]));

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '2',
        'origin_store_id' => $origin->id,
        'destination_store_id' => $destination->id,
    ])->assertSessionHasErrors(['origin_store_bin_id', 'destination_store_bin_id']);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '2',
        'origin_store_id' => $origin->id,
        'destination_store_id' => $destination->id,
        'origin_store_bin_id' => $originBin->id,
        'destination_store_bin_id' => $destinationBin->id,
    ])->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $origin->id,
        'movement' => $ctx['ta']->id,
        'bin' => $originBin->id,
    ]));

    $balance = app(StockBalance::class);

    expect($balance->binProductBalance($ctx['product']->id, $origin->id, $originBin->id))->toBe('3.000')
        ->and($balance->binProductBalance($ctx['product']->id, $destination->id, $destinationBin->id))->toBe('2.000')
        ->and(StockTotal::query()->where('store_id', $origin->id)->value('total'))->toBe('3.000')
        ->and(StockTotal::query()->where('store_id', $destination->id)->value('total'))->toBe('2.000');
});

it('POST no apunta producto ni almacén de otra company', function () {
    $ctx = stockEntryHttpSetup();
    $other = Company::factory()->create();
    $foreignProduct = Product::factory()->create([
        'company_id' => $other->id,
        'stock_management' => true,
    ]);
    $foreignStore = Store::factory()->create(['company_id' => $other->id]);

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $foreignProduct->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertSessionHasErrors('product_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $foreignStore->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertSessionHasErrors('store_id');

    $this->getJson(route('stocks.inventory.bins', $foreignStore))->assertNotFound();

    expect(Stock::query()->count())->toBe(0);
});

it('el Index muestra CTA de alta solo con inventory.create', function () {
    $ctx = stockEntryHttpSetup();

    $this->get(route('stocks.inventory.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('can.create', true));

    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Index.tsx'));
    $desk = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Movements.tsx'));
    $form = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/components/InventoryMovementForm.tsx'));

    expect($index)->toContain('inventario_nuevo')
        ->and($index)->toContain('/admin/stocks/inventory/movements')
        ->and($desk)->not->toContain('RecordEditLayout')
        ->and($form)->toContain('NumberInput')
        ->and($form)->toContain('readOnly')
        ->and($form)->not->toContain('observaciones');
});
