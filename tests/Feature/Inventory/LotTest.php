<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\CreateLot;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Actions\TransferStock;
use App\Domains\Inventory\Http\Requests\InventoryHistoryTableRequest;
use App\Domains\Inventory\Http\Requests\InventoryTableRequest;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StockBalance;
use App\Domains\Inventory\Support\StockLotAllocator;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';
require_once __DIR__.'/../Catalog/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function lotSetup(): array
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

    $product = Product::factory()->physical()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'batch_management' => false,
        'name' => 'Tornillo lote',
    ]);
    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave lote',
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();
    $ta = StockMovement::query()->where('acronym', 'TA')->firstOrFail();
    $di = StockMovement::query()->where('acronym', 'DI')->firstOrFail();

    return compact('company', 'user', 'unit', 'product', 'store', 'em', 'sm', 'ta', 'di');
}

function lotHttpSetup(): array
{
    $ctx = lotSetup();
    actingInventoryUser($ctx['company']);

    return $ctx;
}

function recordLotStock(array $ctx, array $overrides = []): Stock
{
    return app(RecordStock::class)->handle(array_merge([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ], $overrides));
}

function seedTwoLots(array $ctx): array
{
    $flagOn = (bool) $ctx['product']->fresh()->batch_management;

    if ($flagOn) {
        $first = app(CreateLot::class)->handle([
            'company_id' => $ctx['company']->id,
            'product_id' => $ctx['product']->id,
            'code' => Lot::STARTUP_CODE,
        ], systemBootstrap: true);
        recordLotStock($ctx, ['qty' => '6', 'lot_id' => $first->id]);
        $second = Lot::factory()->create([
            'company_id' => $ctx['company']->id,
            'product_id' => $ctx['product']->id,
            'code' => 'L-2',
        ]);
        recordLotStock($ctx, ['qty' => '8', 'lot_id' => $second->id]);

        return [
            'first' => $first->fresh(),
            'second' => $second,
        ];
    }

    recordLotStock($ctx, ['qty' => '6']);
    $second = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-2',
    ]);
    recordLotStock($ctx, ['qty' => '8']);

    return [
        'first' => Lot::query()->where('product_id', $ctx['product']->id)->where('code', Lot::STARTUP_CODE)->firstOrFail(),
        'second' => $second,
    ];
}

/**
 * @return array{store: Store, binA: StoreBin, binB: StoreBin}
 */
function lotMappedStore(array $ctx): array
{
    $store = Store::factory()->hasMap()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave mapa lote',
    ]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $store->id,
    ]);
    $binA = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $store->id,
        'store_zone_id' => $zone->id,
        'code' => 'A-01',
    ]);
    $binB = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $store->id,
        'store_zone_id' => $zone->id,
        'code' => 'B-01',
    ]);

    return compact('store', 'binA', 'binB');
}

/**
 * Contraejemplo 25: lote 1 entra 6 en A y 10 en B; L-2 entra 8 en A.
 *
 * @return array{store: Store, binA: StoreBin, binB: StoreBin, first: Lot, second: Lot}
 */
function seedMappedAbCounterexample(array $ctx): array
{
    $mapped = lotMappedStore($ctx);

    recordLotStock($ctx, [
        'store_id' => $mapped['store']->id,
        'store_bin_id' => $mapped['binA']->id,
        'qty' => '6',
    ]);
    recordLotStock($ctx, [
        'store_id' => $mapped['store']->id,
        'store_bin_id' => $mapped['binB']->id,
        'qty' => '10',
    ]);
    $second = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-2',
    ]);
    recordLotStock($ctx, [
        'store_id' => $mapped['store']->id,
        'store_bin_id' => $mapped['binA']->id,
        'qty' => '8',
    ]);

    return [
        'store' => $mapped['store'],
        'binA' => $mapped['binA'],
        'binB' => $mapped['binB'],
        'first' => Lot::query()->where('product_id', $ctx['product']->id)->where('code', Lot::STARTUP_CODE)->firstOrFail(),
        'second' => $second,
    ];
}

it('migración lots unique y stocks.lot_id NOT NULL', function () {
    expect(Schema::hasTable('lots'))->toBeTrue()
        ->and(Schema::hasColumn('lots', 'company_id'))->toBeTrue()
        ->and(Schema::hasColumn('lots', 'product_id'))->toBeTrue()
        ->and(Schema::hasColumn('lots', 'code'))->toBeTrue()
        ->and(Schema::hasColumn('lots', 'deleted_at'))->toBeTrue()
        ->and(Schema::hasColumn('stocks', 'lot_id'))->toBeTrue()
        ->and(Schema::hasColumn('stocks', 'operation_group_id'))->toBeTrue();

    $ctx = lotSetup();
    $line = recordLotStock($ctx);

    expect($line->lot_id)->not->toBeNull();

    expect(fn () => Stock::query()->create([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'unit_id' => $ctx['unit']->id,
        'qty' => '1.000',
        'result' => '1.000',
        'operation' => 's',
    ]))->toThrow(QueryException::class);
});

it('la factory crea un lote de la company', function () {
    $company = Company::factory()->create();
    $lot = Lot::factory()->create(['company_id' => $company->id]);

    expect($lot->company_id)->toBe($company->id)
        ->and($lot->code)->not->toBe(Lot::STARTUP_CODE);
});

it('producto sin movimientos no tiene lote y la primera entrada crea 1', function () {
    $ctx = lotSetup();

    expect(Lot::query()->where('product_id', $ctx['product']->id)->count())->toBe(0);

    $line = recordLotStock($ctx, ['qty' => '2']);
    $lot = Lot::query()->where('product_id', $ctx['product']->id)->firstOrFail();

    expect($lot->code)->toBe(Lot::STARTUP_CODE)
        ->and($line->lot_id)->toBe($lot->id)
        ->and($line->result)->toBe('2.000');
});

it('rechaza alta manual del código 1', function () {
    $ctx = lotSetup();
    $ctx['product']->forceFill(['batch_management' => true])->save();

    expect(fn () => app(CreateLot::class)->handle([
        'product_id' => $ctx['product']->id,
        'code' => Lot::STARTUP_CODE,
    ]))->toThrow(ValidationException::class, __('kardex_lote_codigo_reservado'));

    $lot = app(CreateLot::class)->handle([
        'product_id' => $ctx['product']->id,
        'code' => 'L-9',
    ]);

    expect($lot->code)->toBe('L-9');
});

it('dos productos pueden tener cada uno el lote 1', function () {
    $ctx = lotSetup();
    $other = Product::factory()->physical()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
    ]);

    recordLotStock($ctx);
    recordLotStock($ctx, ['product_id' => $other->id]);

    expect(Lot::query()->where('code', Lot::STARTUP_CODE)->count())->toBe(2);
});

it('salida deja saldo de lote -2 y cuadra StockTotal', function () {
    $ctx = lotSetup();
    recordLotStock($ctx, ['qty' => '10']);
    $line = recordLotStock($ctx, [
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '12',
    ]);

    expect($line->result)->toBe('-2.000')
        ->and(StockTotal::query()->where('product_id', $ctx['product']->id)->value('total'))->toBe('-2.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $ctx['store']->id))->toBe('-2.000');
});

it('el saldo de lote en la company suma 9+3 = 12', function () {
    $ctx = lotSetup();
    $storeB = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave lote B',
    ]);

    recordLotStock($ctx, ['qty' => '9']);
    recordLotStock($ctx, [
        'store_id' => $storeB->id,
        'qty' => '3',
    ]);

    $lot = Lot::query()
        ->where('product_id', $ctx['product']->id)
        ->where('code', Lot::STARTUP_CODE)
        ->firstOrFail();
    $allocator = app(StockLotAllocator::class);
    $inA = $allocator->lotResult($ctx['product']->id, $ctx['store']->id, $lot->id);
    $inB = $allocator->lotResult($ctx['product']->id, $storeB->id, $lot->id);

    expect($inA)->toBe('9.000')
        ->and($inB)->toBe('3.000')
        ->and(bcadd($inA, $inB, 3))->toBe('12.000');
});

it('entrada y devolución y van al último lote creado', function () {
    $ctx = lotSetup();
    $lots = seedTwoLots($ctx);

    $entry = recordLotStock($ctx, ['qty' => '3']);
    $internal = recordLotStock($ctx, [
        'stock_movement_id' => $ctx['di']->id,
        'qty' => '1',
    ]);

    expect($entry->lot_id)->toBe($lots['second']->id)
        ->and($entry->result)->toBe('11.000')
        ->and($internal->lot_id)->toBe($lots['second']->id)
        ->and($internal->result)->toBe('12.000');
});

it('salida FIFO 6+8 parte 10 en 6 y 4 con el mismo grupo', function () {
    $ctx = lotSetup();
    $lots = seedTwoLots($ctx);

    recordLotStock($ctx, [
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '10',
    ]);

    $exits = Stock::query()
        ->where('stock_movement_id', $ctx['sm']->id)
        ->orderBy('id')
        ->get();

    expect($exits)->toHaveCount(2)
        ->and($exits[0]->lot_id)->toBe($lots['first']->id)
        ->and($exits[0]->qty)->toBe('6.000')
        ->and($exits[0]->result)->toBe('0.000')
        ->and($exits[1]->lot_id)->toBe($lots['second']->id)
        ->and($exits[1]->qty)->toBe('4.000')
        ->and($exits[1]->result)->toBe('4.000')
        ->and($exits[0]->operation_group_id)->not->toBeNull()
        ->and($exits[0]->operation_group_id)->toBe($exits[1]->operation_group_id)
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $ctx['store']->id))->toBe('4.000');
});

it('descubierto de salida 15 con 10 deja el último lote en -5', function () {
    $ctx = lotSetup();
    recordLotStock($ctx, ['qty' => '6']);
    $second = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-2',
    ]);
    recordLotStock($ctx, ['qty' => '4']);
    $lots = [
        'first' => Lot::query()->where('product_id', $ctx['product']->id)->where('code', Lot::STARTUP_CODE)->firstOrFail(),
        'second' => $second,
    ];

    recordLotStock($ctx, [
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '15',
    ]);

    $first = Stock::query()
        ->where('lot_id', $lots['first']->id)
        ->where('store_id', $ctx['store']->id)
        ->orderByDesc('id')
        ->firstOrFail();
    $second = Stock::query()
        ->where('lot_id', $lots['second']->id)
        ->where('store_id', $ctx['store']->id)
        ->orderByDesc('id')
        ->firstOrFail();

    expect($first->result)->toBe('0.000')
        ->and($second->result)->toBe('-5.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $ctx['store']->id))->toBe('-5.000');
});

it('traspaso 10 hereda FIFO 6+4 en destino', function () {
    $ctx = lotSetup();
    $lots = seedTwoLots($ctx);
    $destination = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave destino',
    ]);

    app(TransferStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '10',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $destination->id,
    ]);

    $dest = Stock::query()
        ->where('store_id', $destination->id)
        ->orderBy('id')
        ->get();

    expect($dest)->toHaveCount(2)
        ->and($dest[0]->lot_id)->toBe($lots['first']->id)
        ->and($dest[0]->qty)->toBe('6.000')
        ->and($dest[1]->lot_id)->toBe($lots['second']->id)
        ->and($dest[1]->qty)->toBe('4.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $ctx['store']->id))->toBe('4.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $destination->id))->toBe('10.000')
        ->and(StockTotal::query()->where('store_id', $destination->id)->value('total'))->toBe('10.000');
});

it('Index y consolidado suman 7+4 = 11', function () {
    $ctx = lotHttpSetup();
    recordLotStock($ctx, ['qty' => '7']);
    Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-2',
    ]);
    recordLotStock($ctx, ['qty' => '4']);

    expect(StockTotal::query()->where('product_id', $ctx['product']->id)->value('total'))->toBe('11.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $ctx['store']->id))->toBe('11.000');

    $this->getJson(route('stocks.inventory.table'))
        ->assertOk()
        ->assertJsonPath('data.0.quantity', '11.000');

    $this->getJson(route('stocks.inventory.table', [
        'sort' => json_encode([['field' => 'quantity', 'dir' => 'desc']]),
    ]))->assertOk();

    $rows = collect($this->getJson(route('stocks.inventory.products.stores', $ctx['product']))
        ->assertOk()
        ->json('data'))
        ->keyBy('id');

    expect($rows[$ctx['store']->id]['quantity'])->toBe('11.000');
});

it('V-01 el apunte crea lote y cuadra consolidado', function () {
    $ctx = lotSetup();
    $line = recordLotStock($ctx, ['qty' => '5']);

    expect(Lot::query()->whereKey($line->lot_id)->exists())->toBeTrue()
        ->and(StockTotal::query()->where('store_id', $ctx['store']->id)->value('total'))->toBe('5.000');
});

it('R-TEN-05 aísla lote y línea entre companies', function () {
    $ctx = lotSetup();
    $line = recordLotStock($ctx);
    $lot = Lot::query()->findOrFail($line->lot_id);

    $other = Company::factory()->create();
    $foreignProduct = Product::factory()->physical()->create([
        'company_id' => $other->id,
        'stock_management' => true,
    ]);
    $foreignStore = Store::factory()->create(['company_id' => $other->id]);

    expect(fn () => recordLotStock($ctx, [
        'product_id' => $foreignProduct->id,
        'store_id' => $foreignStore->id,
    ]))->toThrow(ValidationException::class);

    actingWithCompany($ctx['user'], $other);

    expect(Lot::query()->whereKey($lot->id)->exists())->toBeFalse()
        ->and(Stock::query()->whereKey($line->id)->exists())->toBeFalse()
        ->and(Lot::query()->count())->toBe(0);
});

it('V-21 POST inventory sigue inventory.create y module stocks', function () {
    $ctx = lotHttpSetup();
    $user = actingInventoryUser($ctx['company']);
    $user->revokePermissionTo('inventory.create');
    $user->unsetRelation('permissions');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertForbidden();
});

it('histórico usa result de lote -2 y no expone columna lote', function () {
    $ctx = lotHttpSetup();
    recordLotStock($ctx, ['qty' => '10']);
    recordLotStock($ctx, [
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '12',
    ]);

    $payload = $this->getJson(route('stocks.inventory.history.table', $ctx['product']))
        ->assertOk()
        ->json();

    $exit = collect($payload['data'])->first(fn (array $row) => $row['quantity'] === '-12.000');

    expect($exit['result'])->toBe('-2.000')
        ->and($exit)->not->toHaveKey('lot_id')
        ->and($exit)->not->toHaveKey('lot_code')
        ->and($exit)->not->toHaveKey('code');
});

it('el puesto no pide lote ni muestra el código 1', function () {
    $ctx = lotHttpSetup();
    recordLotStock($ctx, ['qty' => '3']);

    $this->get(route('stocks.inventory.movements', ['product' => $ctx['product']->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Movements')
            ->missing('lots')
            ->missing('lot')
            ->where('stores.0.quantity', '3.000'));

    $form = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/components/InventoryMovementForm.tsx'));

    expect($form)->toContain('batchManagement')
        ->and($form)->toContain('product.batch_management');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'lot_id' => 1,
    ])->assertSessionHasErrors('lot_id');
});

it('batch_management verdadero exige lote en el puesto', function () {
    $ctx = lotHttpSetup();
    $ctx['product']->forceFill(['batch_management' => true])->save();
    actingInventoryUser($ctx['company'], [...inventoryPermissions(), 'lots.create']);

    $this->get(route('stocks.inventory.movements', ['product' => $ctx['product']->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('product.batch_management', true)
            ->has('can.create_lot'));

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ])->assertSessionHasErrors('lot_id');

    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
        'new_lot_code' => 'BAT-1',
    ])->assertRedirect();

    expect(Lot::query()->where('product_id', $ctx['product']->id)->value('code'))->toBe('BAT-1')
        ->and(Stock::query()->count())->toBe(1);
});

it('apagar batch_management con varios lotes conserva saldos', function () {
    $ctx = lotSetup();
    $ctx['product']->forceFill(['batch_management' => true])->save();
    $lots = seedTwoLots($ctx);

    actingCatalogueUser($ctx['company']);

    $this->put(route('products.update', $ctx['product']), [
        'name' => $ctx['product']->name,
        'status' => ProductStatus::Inactive->value,
        'stock_management' => true,
        'batch_management' => false,
    ])->assertRedirect();

    actingWithCompany($ctx['user'], $ctx['company']);

    $first = Stock::query()->where('lot_id', $lots['first']->id)->orderByDesc('id')->firstOrFail();
    $second = Stock::query()->where('lot_id', $lots['second']->id)->orderByDesc('id')->firstOrFail();

    expect($ctx['product']->fresh()->batch_management)->toBeFalse()
        ->and($first->result)->toBe('6.000')
        ->and($second->result)->toBe('8.000')
        ->and(Lot::query()->where('product_id', $ctx['product']->id)->count())->toBe(2);
});

it('salida FIFO con mapa 10 desde A parte 6 del lote 1 y 4 de L-2', function () {
    $ctx = lotSetup();
    $setup = seedMappedAbCounterexample($ctx);
    $balance = app(StockBalance::class);

    recordLotStock($ctx, [
        'store_id' => $setup['store']->id,
        'store_bin_id' => $setup['binA']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '10',
    ]);

    $exits = Stock::query()
        ->where('stock_movement_id', $ctx['sm']->id)
        ->where('store_id', $setup['store']->id)
        ->orderBy('id')
        ->get();

    $lot1 = Stock::query()
        ->where('lot_id', $setup['first']->id)
        ->where('store_id', $setup['store']->id)
        ->orderByDesc('id')
        ->firstOrFail();
    $lot2 = Stock::query()
        ->where('lot_id', $setup['second']->id)
        ->where('store_id', $setup['store']->id)
        ->orderByDesc('id')
        ->firstOrFail();

    expect($exits)->toHaveCount(2)
        ->and($exits[0]->lot_id)->toBe($setup['first']->id)
        ->and($exits[0]->qty)->toBe('6.000')
        ->and($exits[1]->lot_id)->toBe($setup['second']->id)
        ->and($exits[1]->qty)->toBe('4.000')
        ->and($exits[0]->operation_group_id)->not->toBeNull()
        ->and($exits[0]->operation_group_id)->toBe($exits[1]->operation_group_id)
        ->and($lot1->result)->toBe('10.000')
        ->and($lot2->result)->toBe('4.000')
        ->and($balance->storeBalance($ctx['product']->id, $setup['store']->id))->toBe('14.000')
        ->and(StockTotal::query()->where('store_id', $setup['store']->id)->value('total'))->toBe('14.000')
        ->and($balance->binProductBalance($ctx['product']->id, $setup['store']->id, $setup['binA']->id))->toBe('4.000')
        ->and($balance->binProductBalance($ctx['product']->id, $setup['store']->id, $setup['binB']->id))->toBe('10.000');
});

it('descubierto con mapa salida 15 desde A deja L-2 en -5', function () {
    $ctx = lotSetup();
    $mapped = lotMappedStore($ctx);

    recordLotStock($ctx, [
        'store_id' => $mapped['store']->id,
        'store_bin_id' => $mapped['binA']->id,
        'qty' => '6',
    ]);
    $second = Lot::factory()->create([
        'company_id' => $ctx['company']->id,
        'product_id' => $ctx['product']->id,
        'code' => 'L-2',
    ]);
    recordLotStock($ctx, [
        'store_id' => $mapped['store']->id,
        'store_bin_id' => $mapped['binA']->id,
        'qty' => '4',
    ]);
    $first = Lot::query()->where('product_id', $ctx['product']->id)->where('code', Lot::STARTUP_CODE)->firstOrFail();

    recordLotStock($ctx, [
        'store_id' => $mapped['store']->id,
        'store_bin_id' => $mapped['binA']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '15',
    ]);

    $lot1 = Stock::query()
        ->where('lot_id', $first->id)
        ->where('store_id', $mapped['store']->id)
        ->orderByDesc('id')
        ->firstOrFail();
    $lot2 = Stock::query()
        ->where('lot_id', $second->id)
        ->where('store_id', $mapped['store']->id)
        ->orderByDesc('id')
        ->firstOrFail();

    expect($lot1->result)->toBe('0.000')
        ->and($lot2->result)->toBe('-5.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $mapped['store']->id))->toBe('-5.000')
        ->and(app(StockBalance::class)->binProductBalance($ctx['product']->id, $mapped['store']->id, $mapped['binA']->id))->toBe('-5.000');
});

it('traspaso con mapa en origen hereda FIFO 6+4 desde celda A', function () {
    $ctx = lotSetup();
    $setup = seedMappedAbCounterexample($ctx);
    $destination = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave destino mapa',
    ]);

    app(TransferStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '10',
        'origin_store_id' => $setup['store']->id,
        'destination_store_id' => $destination->id,
        'origin_store_bin_id' => $setup['binA']->id,
    ]);

    $dest = Stock::query()
        ->where('store_id', $destination->id)
        ->orderBy('id')
        ->get();

    expect($dest)->toHaveCount(2)
        ->and($dest[0]->lot_id)->toBe($setup['first']->id)
        ->and($dest[0]->qty)->toBe('6.000')
        ->and($dest[1]->lot_id)->toBe($setup['second']->id)
        ->and($dest[1]->qty)->toBe('4.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $setup['store']->id))->toBe('14.000')
        ->and(app(StockBalance::class)->storeBalance($ctx['product']->id, $destination->id))->toBe('10.000')
        ->and(app(StockBalance::class)->binProductBalance($ctx['product']->id, $setup['store']->id, $setup['binA']->id))->toBe('4.000')
        ->and(app(StockBalance::class)->binProductBalance($ctx['product']->id, $setup['store']->id, $setup['binB']->id))->toBe('10.000');
});

it('Index no ordena por result y el histórico sí conserva result', function () {
    $index = new InventoryTableRequest;
    $history = new InventoryHistoryTableRequest;
    $indexSortable = (new ReflectionProperty(InventoryTableRequest::class, 'sortable'))->getValue($index);
    $historySortable = (new ReflectionProperty(InventoryHistoryTableRequest::class, 'sortable'))->getValue($history);

    expect($indexSortable)->not->toContain('result')
        ->and($indexSortable)->toContain('quantity')
        ->and($historySortable)->toContain('result');
});

it('hay CRUD de Lotes y no hay CRUD de patrones de lote', function () {
    $uris = collect(Route::getRoutes())->map(fn ($route) => $route->uri());

    expect(Route::has('stocks.lots.index'))->toBeTrue()
        ->and(route('stocks.lots.index', absolute: false))->toBe('/admin/stocks/lots')
        ->and($uris->contains(fn (string $uri) => str_contains($uri, 'lot-pattern') || str_contains($uri, 'lote-patron')))
        ->toBeFalse()
        ->and(Route::has('stocks.lots.edit'))->toBeFalse()
        ->and(Route::has('stocks.lots.update'))->toBeFalse();
});
