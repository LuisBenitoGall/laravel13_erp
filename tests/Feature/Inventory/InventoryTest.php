<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Admin\Services\MenuBuilder;
use App\Domains\Catalog\Actions\DeleteProduct;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\DeleteStore;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Actions\UpdateStoreBinStatus;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StockBalance;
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

function inventoryHttpSetup(): array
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
        'name' => 'Tornillo',
    ]);
    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave norte',
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();

    return compact('company', 'user', 'unit', 'product', 'store', 'em', 'sm');
}

/**
 * @param  list<array{field: string, type: string, value: mixed}>  $filter
 * @param  list<array{field: string, dir: string}>  $sort
 * @return array<string, mixed>
 */
function inventoryTableQuery(array $filter = [], array $sort = []): array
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

/**
 * @return array{product: Product, store: Store, mapped: Store}
 */
function inventoryV21StockFixture(Company $company): array
{
    if (! StockMovement::query()->where('acronym', 'EM')->exists()) {
        test()->seed(StockMovementsSeeder::class);
    }

    $unit = Unit::query()->first() ?? Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($unit);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'stock_management' => true,
        'name' => 'Tornillo V21',
    ]);
    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave V21',
    ]);
    $mapped = Store::factory()->hasMap()->create([
        'company_id' => $company->id,
        'name' => 'Mapa V21',
    ]);
    $zone = StoreZone::factory()->create([
        'company_id' => $company->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $company->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();

    app(RecordStock::class)->handle([
        'product_id' => $product->id,
        'store_id' => $store->id,
        'stock_movement_id' => $em->id,
        'qty' => '4',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $product->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $em->id,
        'qty' => '2',
        'store_bin_id' => $bin->id,
    ]);

    return compact('product', 'store', 'mapped');
}

function inventoryV21Url(string $route, bool $needsShow, Company $company): string
{
    if (! $needsShow) {
        return route($route);
    }

    $fx = inventoryV21StockFixture($company);

    if (str_contains($route, 'history')) {
        return route($route, $fx['product']);
    }

    $store = $route === 'stocks.inventory.show.table' ? $fx['mapped'] : $fx['store'];

    return route($route, [$fx['product'], $store]);
}

it('expone rutas de Inventario bajo /admin/stocks/inventory', function () {
    expect(Route::has('stocks.inventory.index'))->toBeTrue()
        ->and(Route::has('stocks.inventory.table'))->toBeTrue()
        ->and(Route::has('stocks.inventory.movements'))->toBeTrue()
        ->and(Route::has('stocks.inventory.create'))->toBeFalse()
        ->and(Route::has('stocks.inventory.store'))->toBeTrue()
        ->and(Route::has('stocks.inventory.bins'))->toBeTrue()
        ->and(Route::has('stocks.inventory.show'))->toBeTrue()
        ->and(Route::has('stocks.inventory.history'))->toBeTrue()
        ->and(Route::has('stocks.inventory.history.table'))->toBeTrue()
        ->and(route('stocks.inventory.index', absolute: false))->toBe('/admin/stocks/inventory')
        ->and(route('stocks.inventory.movements', absolute: false))->toBe('/admin/stocks/inventory/movements')
        ->and(route('stocks.inventory.history', 1, absolute: false))->toBe('/admin/stocks/inventory/1/history')
        ->and(route('stocks.inventory.history.table', 1, absolute: false))->toBe('/admin/stocks/inventory/1/history/table')
        ->and(route('stocks.inventory.show', [1, 2], absolute: false))->toBe('/admin/stocks/inventory/1/2');
});

it('el seeder registra Functionality inventory tras stores y el SA ve el ítem', function () {
    $this->seed(AdminCatalogSeeder::class);

    $module = Module::query()->where('slug', 'stocks')->firstOrFail();
    $slugs = Functionality::query()->where('module_id', $module->id)->orderBy('sort')->pluck('slug')->all();

    expect($slugs)->toBe(['stores', 'inventory', 'lots']);

    foreach (inventoryPermissions() as $permission) {
        expect(Permission::query()->where('name', $permission)->exists())->toBeTrue();
    }

    $company = Company::query()->where('slug', 'acme')->firstOrFail();
    $sa = User::factory()->create();
    $sa->assignRole(Role::SUPER_ADMIN);
    actingWithCompany($sa, $company);
    enableModuleForCompany($company, 'stocks');

    $entry = collect(app(MenuBuilder::class)->forUser($sa))->firstWhere('slug', 'stocks');
    $items = collect($entry['functionalities'] ?? []);

    expect($items->pluck('slug')->all())->toBe(['stores', 'inventory', 'lots'])
        ->and($items->firstWhere('slug', 'inventory')['href'])->toBe('/admin/stocks/inventory')
        ->and($items->firstWhere('slug', 'lots')['href'])->toBe('/admin/stocks/lots');
});

it('el Index muestra saldo 0, negativo y oculta producto sin movimientos', function () {
    $ctx = inventoryHttpSetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '10',
    ]);

    $emptyStore = Store::factory()->create(['company_id' => $ctx['company']->id, 'name' => 'Vacío']);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $emptyStore->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $emptyStore->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '4',
    ]);

    $negStore = Store::factory()->create(['company_id' => $ctx['company']->id, 'name' => 'Negativo']);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $negStore->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '2',
    ]);

    $this->get(route('stocks.inventory.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Index')
            ->where('can.viewAny', true)
            ->where('can.create', true));

    $rows = $this->getJson(route('stocks.inventory.table'))->assertOk()->json('data');
    $byStore = collect($rows)->keyBy('store_id');

    $neverMoved = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'name' => 'Sin movimientos',
    ]);

    expect($byStore)->toHaveCount(3)
        ->and($byStore[$ctx['store']->id]['product_name'])->toBe('Tornillo')
        ->and($byStore[$ctx['store']->id]['store_name'])->toBe('Nave norte')
        ->and($byStore[$ctx['store']->id]['quantity'])->toBe('10.000')
        ->and($byStore[$ctx['store']->id]['unit_name'])->toBe($ctx['unit']->name)
        ->and($byStore[$negStore->id]['quantity'])->toBe('-2.000')
        ->and($byStore[$emptyStore->id]['quantity'])->toBe('0.000')
        ->and(collect($rows)->pluck('product_id')->all())->not->toContain($neverMoved->id);
});

it('guest con inventory.view ve el Index y el histórico y no abre el detalle', function () {
    $ctx = inventoryHttpSetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);

    actingInventoryUser($ctx['company'], ['stocks.access', 'inventory.view']);

    $this->get(route('stocks.inventory.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('can.viewAny', false)
            ->where('can.create', false));

    $this->getJson(route('stocks.inventory.table'))->assertOk();
    $this->get(route('stocks.inventory.history', $ctx['product']))->assertOk();
    $this->getJson(route('stocks.inventory.history.table', $ctx['product']))->assertOk();

    $this->get(route('stocks.inventory.show', [$ctx['product'], $ctx['store']]))->assertForbidden();
    $this->getJson(route('stocks.inventory.show.table', [$ctx['product'], $ctx['store']]))->assertForbidden();
    $this->get(route('stocks.inventory.movements'))->assertForbidden();
    $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ])->assertForbidden();
});

it('redirige Inventario a login si no hay sesión', function () {
    $ctx = inventoryHttpSetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);

    auth()->logout();

    $this->get(route('stocks.inventory.index'))->assertRedirect(route('login'));
    $this->getJson(route('stocks.inventory.table'))->assertUnauthorized();
    $this->get(route('stocks.inventory.show', [$ctx['product'], $ctx['store']]))->assertRedirect(route('login'));
    $this->getJson(route('stocks.inventory.show.table', [$ctx['product'], $ctx['store']]))->assertUnauthorized();
    $this->get(route('stocks.inventory.history', $ctx['product']))->assertRedirect(route('login'));
    $this->getJson(route('stocks.inventory.history.table', $ctx['product']))->assertUnauthorized();
});

it('el Show de una fila a 0 con movimientos abre el detalle', function () {
    $ctx = inventoryHttpSetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '4',
    ]);

    $this->get(route('stocks.inventory.show', [$ctx['product'], $ctx['store']]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Show')
            ->where('quantity', '0.000'));
});

it('el detalle con mapa lista celdas ≠ 0 y sin mapa solo el saldo', function () {
    $ctx = inventoryHttpSetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '6',
    ]);

    $this->get(route('stocks.inventory.show', [$ctx['product'], $ctx['store']]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Show')
            ->where('has_map', false)
            ->where('quantity', '6.000')
            ->where('product.name', 'Tornillo'));

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $binA = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);
    $binB = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '5',
        'store_bin_id' => $binA->id,
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
        'store_bin_id' => $binB->id,
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '2',
        'store_bin_id' => $binB->id,
    ]);

    $this->get(route('stocks.inventory.show', [$ctx['product'], $mapped]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Show')
            ->where('has_map', true));

    $cells = $this->getJson(route('stocks.inventory.show.table', [$ctx['product'], $mapped]))
        ->assertOk()
        ->json('data');

    expect($cells)->toHaveCount(1)
        ->and($cells[0]['id'])->toBe($binA->id)
        ->and($cells[0]['quantity'])->toBe('5.000');
});

it('aísla Inventario entre companies (R-TEN-05)', function () {
    $ctx = inventoryHttpSetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
    ]);

    $other = Company::factory()->create();
    actingInventoryUser($other);
    $foreignProduct = Product::factory()->create([
        'company_id' => $other->id,
        'stock_management' => true,
    ]);
    $foreignStore = Store::factory()->create(['company_id' => $other->id]);
    $foreignMapped = Store::factory()->hasMap()->create(['company_id' => $other->id]);
    $foreignZone = StoreZone::factory()->create([
        'company_id' => $other->id,
        'store_id' => $foreignMapped->id,
    ]);
    $foreignBin = StoreBin::factory()->create([
        'company_id' => $other->id,
        'store_id' => $foreignMapped->id,
        'store_zone_id' => $foreignZone->id,
    ]);
    app(SetDefaultUnit::class)->handle(Unit::factory()->create());
    app(RecordStock::class)->handle([
        'product_id' => $foreignProduct->id,
        'store_id' => $foreignStore->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '9',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $foreignProduct->id,
        'store_id' => $foreignMapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '9',
        'store_bin_id' => $foreignBin->id,
    ]);

    actingInventoryUser($ctx['company']);

    $rows = $this->getJson(route('stocks.inventory.table'))->assertOk()->json('data');

    expect(collect($rows)->pluck('store_id')->all())->toBe([$ctx['store']->id]);

    $this->get(route('stocks.inventory.show', [$foreignProduct, $foreignStore]))->assertNotFound();
    $this->get(route('stocks.inventory.show', [$ctx['product'], $foreignStore]))->assertNotFound();
    $this->get(route('stocks.inventory.show', [$foreignProduct, $ctx['store']]))->assertNotFound();

    $this->getJson(route('stocks.inventory.show.table', [$foreignProduct, $foreignMapped]))
        ->assertNotFound();
    $this->getJson(route('stocks.inventory.show.table', [$ctx['product'], $foreignMapped]))
        ->assertNotFound();

    actingStoresUser($ctx['company']);
    $this->getJson(route('stocks.stores.stock.table', $foreignStore))->assertNotFound();
});

dataset('inventory routes', [
    'index' => ['stocks.inventory.index', 'inventory.view', false],
    'table' => ['stocks.inventory.table', 'inventory.view', false],
    'show' => ['stocks.inventory.show', 'inventory.viewAny', true],
    'show.table' => ['stocks.inventory.show.table', 'inventory.viewAny', true],
    'history' => ['stocks.inventory.history', 'inventory.view', true],
    'history.table' => ['stocks.inventory.history.table', 'inventory.view', true],
]);

it('V-21 bloquea Inventario si stocks no está autorizado', function (string $route, string $permission, bool $needsShow) {
    ensureStocksCatalog();
    $company = Company::factory()->create();
    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(inventoryPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get(inventoryV21Url($route, $needsShow, $company))->assertForbidden();
})->with('inventory routes');

it('V-21 bloquea Inventario si stocks está Inactive', function (string $route, string $permission, bool $needsShow) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    Module::query()->where('slug', 'stocks')->update(['status' => ModuleStatus::Inactive]);

    $this->get(inventoryV21Url($route, $needsShow, $company))->assertForbidden();
})->with('inventory routes');

it('V-21 niega Inventario sin inventory.view', function (string $route, string $permission, bool $needsShow) {
    $company = Company::factory()->create();
    $user = actingInventoryUser($company);
    $user->revokePermissionTo($permission);
    $user->unsetRelation('permissions');

    $this->get(inventoryV21Url($route, $needsShow, $company))->assertForbidden();
})->with('inventory routes');

it('V-21 permite Inventario con capas y permiso', function (string $route, string $permission, bool $needsShow) {
    $company = Company::factory()->create();
    actingInventoryUser($company);

    $this->get(inventoryV21Url($route, $needsShow, $company))->assertOk();
})->with('inventory routes');

it('V-21 bloquea Inventario si stocks está apagado para la company', function (string $route, string $permission, bool $needsShow) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    app(DisableModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->get(inventoryV21Url($route, $needsShow, $company))->assertForbidden();
})->with('inventory routes');

it('V-21 bloquea existencias de almacén si stocks no está autorizado', function () {
    ensureStocksCatalog();
    $company = Company::factory()->create();
    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(storesPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());
    $fx = inventoryV21StockFixture($company);

    $this->get(route('stocks.stores.stock.table', $fx['store']))->assertForbidden();
});

it('V-21 bloquea existencias de almacén si stocks está Inactive', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $fx = inventoryV21StockFixture($company);
    Module::query()->where('slug', 'stocks')->update(['status' => ModuleStatus::Inactive]);

    $this->get(route('stocks.stores.stock.table', $fx['store']))->assertForbidden();
});

it('V-21 niega existencias de almacén sin stores.viewAny', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $fx = inventoryV21StockFixture($company);
    $user->revokePermissionTo('stores.viewAny');
    $user->unsetRelation('permissions');

    $this->get(route('stocks.stores.stock.table', $fx['store']))->assertForbidden();
});

it('V-21 permite existencias de almacén con capas y permiso', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $fx = inventoryV21StockFixture($company);

    $this->get(route('stocks.stores.stock.table', $fx['store']))->assertOk();
});

it('V-21 bloquea existencias de almacén si stocks está apagado para la company', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $fx = inventoryV21StockFixture($company);
    app(DisableModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->get(route('stocks.stores.stock.table', $fx['store']))->assertForbidden();
});

it('el Edit de almacén expone el tab Existencias y lista según mapa', function () {
    $ctx = inventoryHttpSetup();
    actingStoresUser($ctx['company']);

    $this->get(route('stocks.stores.edit', $ctx['store']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Inventory/Stores/Edit'));

    $edit = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Edit.tsx'));
    expect($edit)->toContain("labelKey: 'existencias'")
        ->and($edit)->toContain("'existencias'");

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '7',
    ]);

    actingStoresUser($ctx['company']);
    $plain = $this->getJson(route('stocks.stores.stock.table', $ctx['store']))->assertOk()->json('data');

    expect($plain)->toHaveCount(1)
        ->and($plain[0]['product_name'])->toBe('Tornillo')
        ->and($plain[0]['quantity'])->toBe('7.000')
        ->and($plain[0]['bin_code'])->toBeNull();

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
        'store_bin_id' => $bin->id,
    ]);

    $rows = $this->getJson(route('stocks.stores.stock.table', $mapped))->assertOk()->json('data');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['bin_code'])->toBe($bin->code)
        ->and($rows[0]['quantity'])->toBe('3.000');
});

it('el listado de celdas suma productos y una celda vacía muestra 0', function () {
    $ctx = inventoryHttpSetup();
    actingStoresUser($ctx['company']);

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);
    $empty = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);
    $otherProduct = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
        'store_bin_id' => $bin->id,
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $otherProduct->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
        'store_bin_id' => $bin->id,
    ]);

    $rows = collect($this->getJson(route('stocks.stores.zones.bins.table', [$mapped, $zone]))->assertOk()->json('data'))
        ->keyBy('id');

    expect($rows[$bin->id]['quantity'])->toBe('5.000')
        ->and($rows[$empty->id]['quantity'])->toBe('0.000');
});

it('rechaza desactivar una celda con cantidad distinta de cero', function () {
    $ctx = inventoryHttpSetup();
    actingStoresUser($ctx['company']);

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '1',
        'store_bin_id' => $bin->id,
    ]);

    $this->patchJson(route('stocks.stores.zones.bins.status', [$mapped, $zone, $bin]), [
        'status' => 'inactive',
    ])->assertUnprocessable();

    expect($bin->fresh()->status)->toBe(StoreBinStatus::Active);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '1',
        'store_bin_id' => $bin->id,
    ]);

    app(UpdateStoreBinStatus::class)->handle($bin->fresh(), StoreBinStatus::Inactive);

    expect($bin->fresh()->status)->toBe(StoreBinStatus::Inactive);
});

it('rechaza desactivar una celda con saldo negativo', function () {
    $ctx = inventoryHttpSetup();
    actingStoresUser($ctx['company']);

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '2',
        'store_bin_id' => $bin->id,
    ]);

    $this->patchJson(route('stocks.stores.zones.bins.status', [$mapped, $zone, $bin]), [
        'status' => 'inactive',
    ])->assertUnprocessable();

    expect($bin->fresh()->status)->toBe(StoreBinStatus::Active);
});

it('omite producto o almacén borrados en Index y Existencias', function () {
    $ctx = inventoryHttpSetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '8',
    ]);

    $kept = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'name' => 'Tuerca viva',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $kept->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);

    app(DeleteProduct::class)->handle($ctx['product']);

    $index = $this->getJson(route('stocks.inventory.table'))->assertOk()->json();
    $indexRows = collect($index['data']);

    expect($indexRows->pluck('product_id')->all())->not->toContain($ctx['product']->id)
        ->and($indexRows->pluck('product_name')->all())->not->toContain(null)
        ->and($indexRows->pluck('product_id')->all())->toContain($kept->id);

    actingStoresUser($ctx['company']);
    $plain = collect($this->getJson(route('stocks.stores.stock.table', $ctx['store']))->assertOk()->json('data'));

    expect($plain->pluck('product_id')->all())->not->toContain($ctx['product']->id)
        ->and($plain->pluck('product_id')->all())->toContain($kept->id);

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);
    $mappedProduct = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'name' => 'Arandela mapa',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $mappedProduct->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '5',
        'store_bin_id' => $bin->id,
    ]);

    actingStoresUser($ctx['company']);
    $mappedRows = collect($this->getJson(route('stocks.stores.stock.table', $mapped))->assertOk()->json('data'));
    expect($mappedRows)->toHaveCount(1);

    app(DeleteProduct::class)->handle($mappedProduct);

    $afterMapped = collect($this->getJson(route('stocks.stores.stock.table', $mapped))->assertOk()->json('data'));
    expect($afterMapped->pluck('product_id')->all())->not->toContain($mappedProduct->id)
        ->and($afterMapped->pluck('product_name')->all())->not->toContain(null);

    actingInventoryUser($ctx['company']);
    $storeToDelete = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave a borrar',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $kept->id,
        'store_id' => $storeToDelete->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '6',
    ]);

    $beforeStore = collect($this->getJson(route('stocks.inventory.table'))->assertOk()->json('data'));
    expect($beforeStore->pluck('store_id')->all())->toContain($storeToDelete->id);

    app(DeleteStore::class)->handle($storeToDelete);

    $afterStore = $this->getJson(route('stocks.inventory.table'))->assertOk()->json();
    $afterStoreRows = collect($afterStore['data']);

    expect($afterStoreRows->pluck('store_id')->all())->not->toContain($storeToDelete->id)
        ->and($afterStoreRows->pluck('store_name')->all())->not->toContain(null)
        ->and($afterStoreRows->pluck('store_id')->all())->toContain($ctx['store']->id);

    actingStoresUser($ctx['company']);
    $this->getJson(route('stocks.stores.stock.table', $storeToDelete))->assertNotFound();
});

it('Existencias unmapped proyecta product_name y quantity y ordena 200', function () {
    $ctx = inventoryHttpSetup();
    actingStoresUser($ctx['company']);

    $other = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'name' => 'Arandela',
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $other->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '9',
    ]);

    $sql = app(StockBalance::class)->storeExistenciasQuery($ctx['store'])->toSql();
    expect($sql)->toContain('product_name')
        ->and($sql)->toContain('quantity');

    $byName = $this->getJson(route('stocks.stores.stock.table', array_merge(
        [$ctx['store']],
        inventoryTableQuery(sort: [['field' => 'product_name', 'dir' => 'asc']]),
    )))->assertOk()->json('data');

    expect($byName[0]['product_name'])->toBe('Arandela')
        ->and($byName[0]['quantity'])->toBe('9.000')
        ->and($byName[1]['product_name'])->toBe('Tornillo');

    $this->getJson(route('stocks.stores.stock.table', array_merge(
        [$ctx['store']],
        inventoryTableQuery(sort: [['field' => 'quantity', 'dir' => 'desc']]),
    )))->assertOk()
        ->assertJsonPath('data.0.quantity', '9.000');

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $bin = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
        'store_bin_id' => $bin->id,
    ]);

    foreach (['product_name', 'bin_code', 'quantity'] as $field) {
        $this->getJson(route('stocks.stores.stock.table', array_merge(
            [$mapped],
            inventoryTableQuery(sort: [['field' => $field, 'dir' => 'asc']]),
        )))->assertOk();
    }
});

it('aplica header filters y sort de las columnas visibles', function () {
    $ctx = inventoryHttpSetup();

    $other = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => true,
        'name' => 'Arandela',
    ]);
    $otherStore = Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave sur',
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '10',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $other->id,
        'store_id' => $otherStore->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);

    $this->getJson(route('stocks.inventory.table', inventoryTableQuery(
        filter: [['field' => 'product_name', 'type' => 'like', 'value' => 'NOMATCH']],
    )))->assertOk()->assertJsonPath('total', 0);

    $named = $this->getJson(route('stocks.inventory.table', inventoryTableQuery(
        filter: [['field' => 'product_name', 'type' => 'like', 'value' => 'Tornillo']],
    )))->assertOk()->json();

    expect($named['total'])->toBe(1)
        ->and($named['data'][0]['product_name'])->toBe('Tornillo');

    $sorted = $this->getJson(route('stocks.inventory.table', inventoryTableQuery(
        sort: [['field' => 'product_name', 'dir' => 'desc']],
    )))->assertOk()->json('data');

    expect($sorted[0]['product_name'])->toBe('Tornillo')
        ->and($sorted[1]['product_name'])->toBe('Arandela');

    $byQuantity = $this->getJson(route('stocks.inventory.table', inventoryTableQuery(
        sort: [['field' => 'quantity', 'dir' => 'desc']],
    )))->assertOk()->json('data');

    expect($byQuantity[0]['quantity'])->toBe('10.000')
        ->and($byQuantity[1]['quantity'])->toBe('4.000');

    $this->getJson(route('stocks.inventory.table', inventoryTableQuery(
        filter: [['field' => 'quantity', 'type' => '=', 'value' => '10']],
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.quantity', '10.000');

    $this->getJson(route('stocks.inventory.table', inventoryTableQuery(
        filter: [['field' => 'quantity', 'type' => '=', 'value' => '99']],
    )))->assertOk()->assertJsonPath('total', 0);

    $this->getJson(route('stocks.inventory.table', inventoryTableQuery(
        filter: [['field' => 'search', 'type' => 'like', 'value' => 'Nave sur']],
    )))->assertOk()->assertJsonPath('total', 1);

    actingStoresUser($ctx['company']);

    $this->getJson(route('stocks.stores.stock.table', array_merge(
        [$ctx['store']],
        inventoryTableQuery(filter: [['field' => 'product_name', 'type' => 'like', 'value' => 'NOMATCH']]),
    )))->assertOk()->assertJsonPath('total', 0);

    $this->getJson(route('stocks.stores.stock.table', array_merge(
        [$ctx['store']],
        inventoryTableQuery(sort: [['field' => 'product_name', 'dir' => 'asc']]),
    )))->assertOk();

    $this->getJson(route('stocks.stores.stock.table', array_merge(
        [$ctx['store']],
        inventoryTableQuery(sort: [['field' => 'quantity', 'dir' => 'asc']]),
    )))->assertOk();

    $this->getJson(route('stocks.stores.stock.table', array_merge(
        [$ctx['store']],
        inventoryTableQuery(filter: [['field' => 'search', 'type' => 'like', 'value' => 'Tornillo']]),
    )))->assertOk()->assertJsonPath('total', 1);

    actingInventoryUser($ctx['company']);

    $mapped = Store::factory()->hasMap()->create(['company_id' => $ctx['company']->id]);
    $zone = StoreZone::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
    ]);
    $binA = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
        'code' => 'A-01',
    ]);
    $binB = StoreBin::factory()->create([
        'company_id' => $ctx['company']->id,
        'store_id' => $mapped->id,
        'store_zone_id' => $zone->id,
        'code' => 'B-01',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $mapped->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '5',
        'store_bin_id' => $binA->id,
    ]);

    $this->getJson(route('stocks.inventory.show.table', array_merge(
        [$ctx['product'], $mapped],
        inventoryTableQuery(filter: [['field' => 'quantity', 'type' => '=', 'value' => '5']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $binA->id);

    actingStoresUser($ctx['company']);

    $this->getJson(route('stocks.stores.zones.bins.table', array_merge(
        [$mapped, $zone],
        inventoryTableQuery(filter: [['field' => 'quantity', 'type' => '=', 'value' => '0']]),
    )))->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $binB->id);

    $this->getJson(route('stocks.stores.zones.bins.table', array_merge(
        [$mapped, $zone],
        inventoryTableQuery(filter: [['field' => 'quantity', 'type' => '=', 'value' => '99']]),
    )))->assertOk()->assertJsonPath('total', 0);
});

it('ofrece el histórico desde Inventario y no un menú de kardex', function () {
    $uris = collect(Route::getRoutes())
        ->map(fn ($route) => $route->uri())
        ->filter(fn (string $uri) => str_starts_with($uri, 'admin/stocks'));

    expect($uris->contains(fn (string $uri) => str_contains($uri, 'kardex') || str_contains($uri, 'stock-movements')))
        ->toBeFalse()
        ->and(Route::has('stocks.kardex.index'))->toBeFalse()
        ->and(Route::has('stocks.inventory.history'))->toBeTrue()
        ->and(class_exists(StockTotal::class))->toBeTrue();

    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Index.tsx'));
    $show = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Show.tsx'));
    $desk = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Movements.tsx'));
    $history = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/History.tsx'));

    expect($index)->toContain('ServerTable')
        ->and($index)->toContain('inventario_historico')
        ->and($index)->not->toContain('kardex')
        ->and($show)->not->toContain('kardex')
        ->and($show)->toContain('inventario_detalle')
        ->and($desk)->not->toContain('RecordEditLayout')
        ->and($desk)->not->toContain('observaciones')
        ->and($history)->toContain('ServerTable')
        ->and($history)->not->toContain('created_by');
});
