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
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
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

function stockMovementsSetup(): array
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
        'name' => 'Tornillo puesto',
        'manual_ref' => 'MAN-01',
    ]);
    $product->forceFill(['ref' => 'REF-01'])->save();

    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave norte',
    ]);
    $em = StockMovement::query()->where('acronym', 'EM')->firstOrFail();
    $sm = StockMovement::query()->where('acronym', 'SM')->firstOrFail();
    $ta = StockMovement::query()->where('acronym', 'TA')->firstOrFail();

    return compact('company', 'user', 'unit', 'product', 'store', 'em', 'sm', 'ta');
}

function stockMovementsUrl(string $route, Company $company, ?Product $product = null): string
{
    if ($route === 'stocks.inventory.products.stores') {
        $unit = Unit::query()->first() ?? Unit::factory()->create();
        app(SetDefaultUnit::class)->handle($unit);
        $product ??= Product::factory()->create([
            'company_id' => $company->id,
            'stock_management' => true,
        ]);

        return route($route, $product);
    }

    if ($route === 'stocks.inventory.products.search') {
        return route($route, ['q' => 'Tornillo']);
    }

    return route($route);
}

it('expone el puesto bajo /admin/stocks/inventory/movements y retira /create', function () {
    expect(Route::has('stocks.inventory.movements'))->toBeTrue()
        ->and(Route::has('stocks.inventory.products.search'))->toBeTrue()
        ->and(Route::has('stocks.inventory.products.stores'))->toBeTrue()
        ->and(Route::has('stocks.inventory.create'))->toBeFalse()
        ->and(route('stocks.inventory.movements', absolute: false))->toBe('/admin/stocks/inventory/movements')
        ->and(route('stocks.inventory.products.search', absolute: false))->toBe('/admin/stocks/inventory/products/search');
});

it('GET create responde 404', function () {
    stockMovementsSetup();

    $this->get('/admin/stocks/inventory/create')->assertNotFound();
});

it('abre el puesto vacío con últimos 5 de la company', function () {
    $ctx = stockMovementsSetup();

    foreach (range(1, 6) as $i) {
        app(RecordStock::class)->handle([
            'product_id' => $ctx['product']->id,
            'store_id' => $ctx['store']->id,
            'stock_movement_id' => $ctx['em']->id,
            'qty' => (string) $i,
        ]);
    }

    $this->get(route('stocks.inventory.movements'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Movements')
            ->where('product', null)
            ->has('recent', 5)
            ->where('recent.0.quantity', '6.000')
            ->has('movements')
            ->missing('observations'));
});

it('los últimos 5 muestran la salida con signo negativo', function () {
    $ctx = stockMovementsSetup();

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '5',
    ]);
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['sm']->id,
        'qty' => '2',
    ]);

    $this->get(route('stocks.inventory.movements'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('recent', 2)
            ->where('recent.0.quantity', '-2.000')
            ->where('recent.0.product_name', 'Tornillo puesto')
            ->where('recent.0.store_name', 'Nave norte')
            ->where('recent.1.quantity', '5.000'));
});

it('precarga el artículo por query y lista almacenes Active con saldo 0', function () {
    $ctx = stockMovementsSetup();
    Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'name' => 'Nave vacía',
    ]);
    Store::factory()->create([
        'company_id' => $ctx['company']->id,
        'status' => StoreStatus::Inactive,
        'name' => 'Cerrado',
    ]);

    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '4',
    ]);

    $this->get(route('stocks.inventory.movements', ['product' => $ctx['product']->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Movements')
            ->where('product.id', $ctx['product']->id)
            ->where('product.name', 'Tornillo puesto')
            ->has('stores', 2)
            ->where('context.store_id', null));

    $rows = collect($this->getJson(route('stocks.inventory.products.stores', $ctx['product']))
        ->assertOk()
        ->json('data'))
        ->keyBy('name');

    expect($rows['Nave norte']['quantity'])->toBe('4.000')
        ->and($rows['Nave vacía']['quantity'])->toBe('0.000')
        ->and($rows->has('Cerrado'))->toBeFalse();
});

it('busca por nombre, ref y manual_ref y respeta tope y q vacío', function () {
    $ctx = stockMovementsSetup();

    Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => false,
        'name' => 'Tornillo sin stock',
    ]);

    foreach (range(1, 21) as $i) {
        Product::factory()->create([
            'company_id' => $ctx['company']->id,
            'stock_management' => true,
            'name' => 'Lote '.$i,
        ]);
    }

    $this->getJson(route('stocks.inventory.products.search'))
        ->assertOk()
        ->assertJsonPath('data', []);

    $this->getJson(route('stocks.inventory.products.search', ['q' => 'Tornillo']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $ctx['product']->id)
        ->assertJsonCount(1, 'data');

    $this->getJson(route('stocks.inventory.products.search', ['q' => 'REF-01']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $ctx['product']->id);

    $this->getJson(route('stocks.inventory.products.search', ['q' => 'MAN-01']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $ctx['product']->id);

    $this->getJson(route('stocks.inventory.products.search', ['q' => 'Lote']))
        ->assertOk()
        ->assertJsonCount(20, 'data');
});

it('POST permanece en el puesto y recuerda contexto sin cantidad', function () {
    $ctx = stockMovementsSetup();

    $response = $this->post(route('stocks.inventory.store'), [
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '3',
    ]);

    $response->assertRedirect(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['em']->id,
    ]))->assertSessionHas('success', __('inventario_movimiento_creado'));

    expect((string) parse_url((string) $response->headers->get('Location'), PHP_URL_QUERY))
        ->not->toContain('qty=');

    $this->get(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $ctx['store']->id,
        'movement' => $ctx['em']->id,
    ]))->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('product.id', $ctx['product']->id)
            ->where('context.store_id', $ctx['store']->id)
            ->where('context.movement_id', $ctx['em']->id)
            ->has('recent', 1));
});

it('guest con inventory.view no abre el puesto ni search ni stores', function () {
    $ctx = stockMovementsSetup();
    actingInventoryUser($ctx['company'], ['stocks.access', 'inventory.view']);

    $this->get(route('stocks.inventory.movements'))->assertForbidden();
    $this->getJson(route('stocks.inventory.products.search', ['q' => 'Tornillo']))->assertForbidden();
    $this->getJson(route('stocks.inventory.products.stores', $ctx['product']))->assertForbidden();
});

it('redirige el puesto a login si no hay sesión', function () {
    $ctx = stockMovementsSetup();
    auth()->logout();

    $this->get(route('stocks.inventory.movements'))->assertRedirect(route('login'));
    $this->getJson(route('stocks.inventory.products.search', ['q' => 'a']))->assertUnauthorized();
    $this->getJson(route('stocks.inventory.products.stores', $ctx['product']))->assertUnauthorized();
});

it('aísla search, stores, últimos 5 y query de otra company', function () {
    $ctx = stockMovementsSetup();
    app(RecordStock::class)->handle([
        'product_id' => $ctx['product']->id,
        'store_id' => $ctx['store']->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '2',
    ]);

    $other = Company::factory()->create();
    actingInventoryUser($other);
    $foreign = Product::factory()->create([
        'company_id' => $other->id,
        'stock_management' => true,
        'name' => 'Tornillo ajeno',
    ]);
    $foreignStore = Store::factory()->create(['company_id' => $other->id, 'name' => 'Nave ajena']);
    app(SetDefaultUnit::class)->handle(Unit::factory()->create());
    app(RecordStock::class)->handle([
        'product_id' => $foreign->id,
        'store_id' => $foreignStore->id,
        'stock_movement_id' => $ctx['em']->id,
        'qty' => '9',
    ]);

    actingInventoryUser($ctx['company']);

    $this->getJson(route('stocks.inventory.products.search', ['q' => 'Tornillo']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ctx['product']->id);

    $this->get(route('stocks.inventory.movements', ['product' => $foreign->id]))->assertNotFound();
    $this->get(route('stocks.inventory.movements', [
        'product' => $ctx['product']->id,
        'store' => $foreignStore->id,
    ]))->assertNotFound();
    $this->getJson(route('stocks.inventory.products.stores', $foreign))->assertNotFound();

    $noStock = Product::factory()->create([
        'company_id' => $ctx['company']->id,
        'stock_management' => false,
        'name' => 'Sin stock',
    ]);
    $this->get(route('stocks.inventory.movements', ['product' => $noStock->id]))->assertNotFound();
    $this->getJson(route('stocks.inventory.products.stores', $noStock))->assertNotFound();

    $this->get(route('stocks.inventory.movements'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('recent', 1)
            ->where('recent.0.product_name', 'Tornillo puesto'));
});

dataset('desk routes', [
    'movements' => ['stocks.inventory.movements'],
    'search' => ['stocks.inventory.products.search'],
    'stores' => ['stocks.inventory.products.stores'],
]);

it('V-21 bloquea el puesto si stocks no está autorizado', function (string $route) {
    ensureStocksCatalog();
    $company = Company::factory()->create();
    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(inventoryPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get(stockMovementsUrl($route, $company))->assertForbidden();
})->with('desk routes');

it('V-21 bloquea el puesto si stocks está Inactive', function (string $route) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    Module::query()->where('slug', 'stocks')->update(['status' => ModuleStatus::Inactive]);

    $this->get(stockMovementsUrl($route, $company))->assertForbidden();
})->with('desk routes');

it('V-21 niega el puesto sin inventory.create', function (string $route) {
    $company = Company::factory()->create();
    $user = actingInventoryUser($company);
    $user->revokePermissionTo('inventory.create');
    $user->unsetRelation('permissions');

    $this->get(stockMovementsUrl($route, $company))->assertForbidden();
})->with('desk routes');

it('V-21 permite el puesto con capas y permiso', function (string $route) {
    $company = Company::factory()->create();
    actingInventoryUser($company);

    $this->get(stockMovementsUrl($route, $company))->assertOk();
})->with('desk routes');

it('V-21 bloquea el puesto si stocks está apagado para la company', function (string $route) {
    $company = Company::factory()->create();
    actingInventoryUser($company);
    app(DisableModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->get(stockMovementsUrl($route, $company))->assertForbidden();
})->with('desk routes');

it('Index CTA y fila abren el puesto y guest no ve el acceso de alta', function () {
    $ctx = stockMovementsSetup();

    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Index.tsx'));
    $desk = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Movements.tsx'));
    $form = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/components/InventoryMovementForm.tsx'));

    expect($index)->toContain('/admin/stocks/inventory/movements')
        ->and($index)->toContain('?product=')
        ->and($index)->not->toContain('/inventory/create')
        ->and($index)->toContain('canCreate &&')
        ->and($desk)->toContain('inventario_buscar_articulo')
        ->and($desk)->toContain('inventario_ultimos_movimientos')
        ->and($desk)->toContain('lg:grid-cols-3')
        ->and($desk)->toContain('lg:col-span-1')
        ->and($desk)->toContain('lg:col-span-2')
        ->and($desk)->toContain('absolute top-full')
        ->and($desk)->toContain('Warehouse')
        ->and($desk)->toContain('tabulator-actions-btn')
        ->and($desk)->toContain('tabulator-actions-wrap')
        ->and($desk)->not->toContain('ArrowLeftRight')
        ->and($desk)->toContain('inventario_seleccionar_almacen')
        ->and($desk)->toContain('inventario_selecciona_almacen')
        ->and($desk)->toContain('acciones')
        ->and($form)->toContain('inventario_movimiento_en')
        ->and($desk)->toContain('max-h-[min(18rem,40vh)]')
        ->and($desk)->toContain('overflow-y-auto')
        ->and($desk)->toContain('bg-amber-100')
        ->and($desk)->not->toContain('Mostrar')
        ->and($desk)->not->toContain('ServerTable')
        ->and($form)->toContain('almacen_origen')
        ->and($form)->toContain('readOnly')
        ->and($form)->toContain('md:grid-cols-2')
        ->and($form)->toContain('NumberInput')
        ->and($form)->not->toContain('observaciones')
        ->and(file_exists(resource_path('js/Pages/Inventory/Inventory/Create.tsx')))->toBeFalse();

    $this->get(route('stocks.inventory.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Inventory/Index')
            ->where('can.create', true));

    actingInventoryUser($ctx['company'], ['stocks.access', 'inventory.view']);
    $this->get(route('stocks.inventory.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('can.create', false));
});

it('no expone observaciones, documento, empleado, StockTotal ni traspaso interno de celdas', function () {
    $uris = collect(Route::getRoutes())->map(fn ($route) => $route->uri());

    expect($uris->contains(fn (string $uri) => str_contains($uri, 'stock-total') || str_contains($uri, 'stock_total')))
        ->toBeFalse()
        ->and(Route::has('stocks.stock-totals.index'))->toBeFalse()
        ->and(class_exists(StockTotal::class))->toBeTrue()
        ->and(Route::has('stocks.inventory.create'))->toBeFalse();

    $desk = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/Movements.tsx'));
    $form = (string) file_get_contents(resource_path('js/Pages/Inventory/Inventory/components/InventoryMovementForm.tsx'));

    expect($desk)->not->toContain('observaciones')
        ->and($form)->not->toContain('documento')
        ->and($form)->not->toContain('empleado');

    expect(Stock::query()->count())->toBe(0);
});
