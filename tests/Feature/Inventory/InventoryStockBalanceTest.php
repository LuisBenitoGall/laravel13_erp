<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Actions\TransferStock;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StockBalance;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    $this->product = Product::factory()->create([
        'company_id' => $this->company->id,
        'stock_management' => true,
    ]);
    $this->store = Store::factory()->create(['company_id' => $this->company->id]);
    $this->em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $this->sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();
    $this->di = StockMovement::query()->where('acronym', 'DI')->firstOrFail();
    $this->ta = StockMovement::query()->where('acronym', 'TA')->firstOrFail();
    $this->balance = app(StockBalance::class);
});

function balanceRecord(array $overrides = []): Stock
{
    return app(RecordStock::class)->handle(array_merge([
        'product_id' => test()->product->id,
        'store_id' => test()->store->id,
        'stock_movement_id' => test()->em->id,
        'qty' => '1',
    ], $overrides));
}

it('cuadra el saldo de almacén con el último result de RecordStock', function () {
    balanceRecord(['qty' => '10']);
    $line = balanceRecord([
        'stock_movement_id' => $this->sm->id,
        'qty' => '3',
    ]);

    expect($this->balance->storeBalance($this->product->id, $this->store->id))->toBe('7.000')
        ->and($line->result)->toBe('7.000')
        ->and($this->balance->latestStoreLine($this->product->id, $this->store->id)?->unit_id)->toBe($this->unit->id);
});

it('cuadra el saldo de celda con la suma con signo de RecordStock', function () {
    $store = Store::factory()->hasMap()->create(['company_id' => $this->company->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $this->company->id,
        'store_id' => $store->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $this->company->id,
        'store_id' => $store->id,
        'store_zone_id' => $zone->id,
    ]);

    balanceRecord(['store_id' => $store->id, 'store_bin_id' => $bin->id, 'qty' => '5']);
    balanceRecord([
        'store_id' => $store->id,
        'store_bin_id' => $bin->id,
        'stock_movement_id' => $this->sm->id,
        'qty' => '2',
    ]);
    balanceRecord([
        'store_id' => $store->id,
        'store_bin_id' => $bin->id,
        'stock_movement_id' => $this->di->id,
        'qty' => '1',
    ]);

    expect($this->balance->binProductBalance($this->product->id, $store->id, $bin->id))->toBe('4.000')
        ->and($this->balance->binTotal($bin))->toBe('4.000')
        ->and($this->balance->storeBalance($this->product->id, $store->id))->toBe('4.000');
});

it('el saldo de celda usa operation tras un traspaso', function () {
    $origin = Store::factory()->hasMap()->create(['company_id' => $this->company->id]);
    $destination = Store::factory()->hasMap()->create(['company_id' => $this->company->id]);
    $originZone = StoreZone::factory()->create([
        'company_id' => $this->company->id,
        'store_id' => $origin->id,
    ]);
    $destinationZone = StoreZone::factory()->create([
        'company_id' => $this->company->id,
        'store_id' => $destination->id,
    ]);
    $originBin = StoreBin::factory()->create([
        'company_id' => $this->company->id,
        'store_id' => $origin->id,
        'store_zone_id' => $originZone->id,
    ]);
    $destinationBin = StoreBin::factory()->create([
        'company_id' => $this->company->id,
        'store_id' => $destination->id,
        'store_zone_id' => $destinationZone->id,
    ]);

    balanceRecord([
        'store_id' => $origin->id,
        'store_bin_id' => $originBin->id,
        'qty' => '5',
    ]);

    app(TransferStock::class)->handle([
        'product_id' => $this->product->id,
        'stock_movement_id' => $this->ta->id,
        'qty' => '2',
        'origin_store_id' => $origin->id,
        'destination_store_id' => $destination->id,
        'origin_store_bin_id' => $originBin->id,
        'destination_store_bin_id' => $destinationBin->id,
    ]);

    expect($this->balance->binProductBalance($this->product->id, $origin->id, $originBin->id))->toBe('3.000')
        ->and($this->balance->binProductBalance($this->product->id, $destination->id, $destinationBin->id))->toBe('2.000');
});

it('aísla las lecturas de existencias a la company de sesión (R-TEN-05)', function () {
    balanceRecord(['qty' => '8']);

    $other = Company::factory()->create();
    $foreignProduct = Product::factory()->create([
        'company_id' => $other->id,
        'stock_management' => true,
    ]);
    $foreignStore = Store::factory()->create(['company_id' => $other->id]);

    actingWithCompany($this->user, $other);
    app(RecordStock::class)->handle([
        'product_id' => $foreignProduct->id,
        'store_id' => $foreignStore->id,
        'stock_movement_id' => $this->em->id,
        'qty' => '9',
    ]);

    actingWithCompany($this->user, $this->company);

    expect($this->balance->storeBalance($this->product->id, $this->store->id))->toBe('8.000')
        ->and($this->balance->storeBalance($foreignProduct->id, $foreignStore->id))->toBeNull()
        ->and($this->balance->indexQuery()->count())->toBe(1);
});
