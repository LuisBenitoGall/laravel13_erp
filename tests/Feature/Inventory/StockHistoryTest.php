<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Actions\TransferStock;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Database\Seeders\StockMovementsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function stockHistorySetup(): array
{
    test()->seed(AdminCatalogSeeder::class);
    test()->seed(StockMovementsSeeder::class);

    $company = Company::factory()->create();
    $user = actingInventoryUser($company);
    $unit = Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($unit);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'name' => 'Tornillo histórico',
    ]);
    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave norte',
    ]);
    $otherStore = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave sur',
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();
    $ta = StockMovement::query()->where('acronym', 'TA')->firstOrFail();

    return compact('company', 'user', 'unit', 'product', 'store', 'otherStore', 'em', 'sm', 'ta');
}

/**
 * @param  list<array{field: string, type: string, value: mixed}>  $filter
 * @param  list<array{field: string, dir: string}>  $sort
 * @return array<string, mixed>
 */
function stockHistoryTableQuery(array $filter = [], array $sort = []): array
{
    $params = [];

    if ($filter !== []) {
        $params['filter'] = json_encode($filter);
    }

    if ($sort !== []) {
        $params['sort'] = json_encode($sort);
    }

    return $params;
}

function stockHistoryV21Url(string $route, Company $company): string
{
    $unit = Unit::query()->first() ?? Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($unit);

    if (! StockMovement::query()->where('acronym', 'EM')->exists()) {
        test()->seed(StockMovementsSeeder::class);
    }

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'stock_management' => true,
    ]);
    $store = Store::factory()->create(['company_id' => $company->id]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();

    app(RecordStock::class)->handle([
        'product_id' => $product->id,
        'store_id' => $store->id,
        'stock_movement_id' => $em->id,
        'qty' => '1',
    ]);

    return route($route, $product);
}

it('expone el histórico bajo /admin/stocks/inventory/{product}/history antes del detalle', function () {
    expect(Route::has('stocks.inventory.history'))->toBeTrue()
        ->and(Route::has('stocks.inventory.history.table'))->toBeTrue()
        ->and(route('stocks.inventory.history', 1, absolute: false))->toBe('/admin/stocks/inventory/1/history')
        ->and(route('stocks.inventory.history.table', 1, absolute: false))->toBe('/admin/stocks/inventory/1/history/table');
});

it('abre el histórico vacío de un producto sin líneas', function () {
    $ctx = stockHistorySetup();

    $this->get(route('stocks.inventory.history', $ctx['product']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/History')
            ->where('product.id', $ctx['product']->id)
            ->where('product.name', 'Tornillo histórico'));

    $this->getJson(route('stocks.inventory.history.table', $ctx['product']))
        ->assertOk()
        ->assertJsonPath('total', 0);
});

it('lista líneas de todos los almacenes con signo, saldo y celda vacía sin mapa', function () {
    $ctx = stockHistorySetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '10',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['otherStore']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['otherStore']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '6',
    ]);

    $mapped = Store::factory()->hasMap()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave mapa',
    ]);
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
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
        'store_bin_id' => $bin->id,
    ]);

    app(TransferStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'stock_movement_id' => $ctx['ta']->id,
        'qty' => '1',
        'origin_store_id' => $ctx['store']->id,
        'destination_store_id' => $ctx['otherStore']->id,
    ]);

    $this->get(route('stocks.inventory.history', $ctx['product']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Inventory/Inventory/History'));

    $payload = $this->getJson(route('stocks.inventory.history.table', $ctx['product']))
        ->assertOk()
        ->json();

    $rows = collect($payload['data']);

    expect($payload['total'])->toBe(6)
        ->and($rows->pluck('store_name')->unique()->sort()->values()->all())
        ->toBe(['Nave mapa', 'Nave norte', 'Nave sur']);

    $exit = $rows->first(fn (array $row) => $row['store_id'] === $ctx['otherStore']->id
        && $row['movement_name'] === $ctx['sm']->name);
    $mappedRow = $rows->first(fn (array $row) => $row['store_id'] === $mapped->id);
    $plain = $rows->first(fn (array $row) => $row['store_id'] === $ctx['store']->id
        && $row['movement_name'] === $ctx['em']->name);
    $transferOut = $rows->first(fn (array $row) => $row['store_id'] === $ctx['store']->id
        && $row['movement_name'] === $ctx['ta']->name);
    $transferIn = $rows->first(fn (array $row) => $row['store_id'] === $ctx['otherStore']->id
        && $row['movement_name'] === $ctx['ta']->name);

    expect($exit['quantity'])->toBe('-6.000')
        ->and($exit['result'])->toBe('-2.000')
        ->and($exit['bin_code'])->toBeNull()
        ->and($mappedRow['bin_code'])->toBe('A-01')
        ->and($plain['quantity'])->toBe('10.000')
        ->and($plain['bin_code'])->toBeNull()
        ->and($transferOut['quantity'])->toBe('-1.000')
        ->and($transferIn['quantity'])->toBe('1.000')
        ->and($rows->first())->not->toHaveKey('created_by')
        ->and($rows->first())->toHaveKeys(['created_at', 'store_name', 'movement_name', 'quantity', 'result', 'bin_code']);
});

it('ordena el histórico por created_at e id descendente', function () {
    $ctx = stockHistorySetup();

    $first = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);
    $second = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ]);

    Stock::query()->whereKey($first->id)->update(['created_at' => now()->subDay()]);
    Stock::query()->whereKey($second->id)->update(['created_at' => now()]);

    $rows = $this->getJson(route('stocks.inventory.history.table', $ctx['product']))
        ->assertOk()
        ->json('data');

    expect($rows[0]['id'])->toBe($second->id)
        ->and($rows[1]['id'])->toBe($first->id);
});

it('con la misma fecha ordena el histórico por id descendente', function () {
    $ctx = stockHistorySetup();

    $first = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);
    $second = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ]);

    $stamp = now()->startOfSecond();
    Stock::query()->whereKey($first->id)->update(['created_at' => $stamp]);
    Stock::query()->whereKey($second->id)->update(['created_at' => $stamp]);

    $rows = $this->getJson(route('stocks.inventory.history.table', $ctx['product']))
        ->assertOk()
        ->json('data');

    expect($rows[0]['id'])->toBe($second->id)
        ->and($rows[1]['id'])->toBe($first->id);
});

it('ordena el histórico por almacén cuando se pide ese sort', function () {
    $ctx = stockHistorySetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['otherStore']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ]);

    $rows = $this->getJson(route('stocks.inventory.history.table', array_merge(
        [$ctx['product']],
        stockHistoryTableQuery(sort: [['field' => 'store_name', 'dir' => 'asc']]),
    )))->assertOk()->json('data');

    expect(collect($rows)->pluck('store_name')->all())->toBe(['Nave norte', 'Nave sur']);
});

it('filtra el histórico por intervalo de fecha, almacén, tipo y celda', function () {
    $ctx = stockHistorySetup();

    $old = app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '5',
    ]);
    Stock::query()->whereKey($old->id)->update(['created_at' => '2026-01-10 08:00:00']);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['otherStore']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['otherStore']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '1',
    ]);

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
        'code' => 'B-02',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
        'store_bin_id' => $bin->id,
    ]);

    $this->getJson(route('stocks.inventory.history.table', array_merge(
        [$ctx['product']],
        stockHistoryTableQuery(filter: [[
            'field' => 'created_at',
            'type' => 'date_between',
            'value' => ['from' => '2026-01-01', 'to' => '2026-01-31'],
        ]]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $old->id);

    $byStore = $this->getJson(route('stocks.inventory.history.table', array_merge(
        [$ctx['product']],
        stockHistoryTableQuery(filter: [['field' => 'store_name', 'type' => 'like', 'value' => 'Nave sur']]),
    )))->assertOk()->json();

    expect($byStore['total'])->toBe(2)
        ->and(collect($byStore['data'])->pluck('store_name')->unique()->all())->toBe(['Nave sur']);

    $this->getJson(route('stocks.inventory.history.table', array_merge(
        [$ctx['product']],
        stockHistoryTableQuery(filter: [['field' => 'movement_name', 'type' => 'like', 'value' => $ctx['sm']->name]]),
    )))->assertOk()
        ->assertJsonPath('total', 1);

    $this->getJson(route('stocks.inventory.history.table', array_merge(
        [$ctx['product']],
        stockHistoryTableQuery(filter: [['field' => 'bin_code', 'type' => 'like', 'value' => 'B-02']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.bin_code', 'B-02');

    $this->getJson(route('stocks.inventory.history.table', array_merge(
        [$ctx['product']],
        stockHistoryTableQuery(filter: [['field' => 'quantity', 'type' => '=', 'value' => '-1']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.quantity', '-1.000');
});

it('guest con inventory.view ve el histórico y no el detalle', function () {
    $ctx = stockHistorySetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);

    actingInventoryUser($ctx['company'], ['stocks.access', 'inventory.view']);

    $this->get(route('stocks.inventory.history', $ctx['product']))->assertOk();
    $this->getJson(route('stocks.inventory.history.table', $ctx['product']))->assertOk();
    $this->get(route('stocks.inventory.show', [$ctx['product'], $ctx['store']]))->assertForbidden();
});

it('niega el histórico sin inventory.view', function () {
    $ctx = stockHistorySetup();
    actingInventoryUser($ctx['company'], ['stocks.access']);

    $this->get(route('stocks.inventory.history', $ctx['product']))->assertForbidden();
    $this->getJson(route('stocks.inventory.history.table', $ctx['product']))->assertForbidden();
});

it('redirige el histórico a login si no hay sesión', function () {
    $ctx = stockHistorySetup();
    auth()->logout();

    $this->get(route('stocks.inventory.history', $ctx['product']))->assertRedirect(route('login'));
    $this->getJson(route('stocks.inventory.history.table', $ctx['product']))->assertUnauthorized();
});

it('aísla el histórico entre companies (R-TEN-05)', function () {
    $ctx = stockHistorySetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ]);

    $other = Company::factory()->create();
    actingInventoryUser($other);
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
        'qty' => '9',
    ]);

    actingInventoryUser($ctx['company']);

    $this->get(route('stocks.inventory.history', $foreignProduct))->assertNotFound();
    $this->getJson(route('stocks.inventory.history.table', $foreignProduct))->assertNotFound();

    $rows = $this->getJson(route('stocks.inventory.history.table', $ctx['product']))
        ->assertOk()
        ->json('data');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['store_id'])->toBe($ctx['store']->id);
});

dataset('history routes', [
    'history' => ['stocks.inventory.history'],
    'history.table' => ['stocks.inventory.history.table'],
]);

it('V-21 bloquea el histórico si stocks no está autorizado', function (string $route) {
    ensureStocksCatalog();
    $company = Company::factory()->create();
    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(inventoryPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get(stockHistoryV21Url($route, $company))->assertForbidden();
})->with('history routes');

it('V-21 bloquea el histórico si stocks está Inactive', function (string $route) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    Module::query()->where('slug', 'stocks')->update(['status' => ModuleStatus::Inactive]);

    $this->get(stockHistoryV21Url($route, $company))->assertForbidden();
})->with('history routes');

it('V-21 niega el histórico sin inventory.view', function (string $route) {
    $company = Company::factory()->create();
    $user = actingInventoryUser($company);
    $user->revokePermissionTo('inventory.view');
    $user->unsetRelation('permissions');

    $this->get(stockHistoryV21Url($route, $company))->assertForbidden();
})->with('history routes');

it('V-21 permite el histórico con capas y permiso', function (string $route) {
    $company = Company::factory()->create();
    actingInventoryUser($company);

    $this->get(stockHistoryV21Url($route, $company))->assertOk();
})->with('history routes');

it('V-21 bloquea el histórico si stocks está apagado para la company', function (string $route) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    app(DisableModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->get(stockHistoryV21Url($route, $company))->assertForbidden();
})->with('history routes');

it('el Index ofrece CTA de histórico y Show sigue en celdas', function () {
    $ctx = stockHistorySetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);

    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Index.tsx'));
    $history = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/History.tsx'));
    $show = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Show.tsx'));

    expect($index)->toContain('inventario_historico')
        ->and($index)->toContain('/history')
        ->and($index)->toContain("id: 'history'")
        ->and($index)->toContain("id: 'view'")
        ->and($history)->toContain('ServerTable')
        ->and($history)->toContain('/history/table')
        ->and($history)->toContain('headerFilterKind: \'date\'')
        ->and($show)->toContain('inventario_detalle');

    $this->get(route('stocks.inventory.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Index')
            ->where('can.viewAny', true));

    $this->get(route('stocks.inventory.show', [$ctx['product'], $ctx['store']]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Show')
            ->where('quantity', '3.000'));
});

it('no expone listado de empresa, usuario, documento ni pantalla StockTotal', function () {
    $uris = collect(Route::getRoutes())
        ->map(fn ($route) => $route->uri())
        ->filter(fn (string $uri) => str_starts_with($uri, 'admin/stocks'));

    expect($uris->contains(fn (string $uri) => str_contains($uri, 'history') && ! str_contains($uri, '{product}') && ! str_contains($uri, '{lot}')))
        ->toBeFalse()
        ->and(Route::has('stocks.inventory.history.index'))->toBeFalse()
        ->and(Route::has('stocks.stock-totals.index'))->toBeFalse()
        ->and(class_exists(StockTotal::class))->toBeTrue();

    $history = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/History.tsx'));

    expect($history)->not->toContain('created_by')
        ->and($history)->not->toContain('documento');
});
