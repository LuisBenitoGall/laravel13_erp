<?php

use App\Domains\Admin\Actions\AuthorizeModuleForCompany;
use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Actions\RevokeModuleAuthorizationForCompany;
use App\Domains\Admin\Actions\SyncManagerPermissionsForCompany;
use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CompanyModuleAuthorization;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Services\MenuBuilder;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

it('el seeder registra Module stocks Optional Active con Functionality stores y permisos', function () {
    $this->seed(AdminCatalogSeeder::class);

    $module = Module::query()->where('slug', 'stocks')->firstOrFail();

    expect($module->level)->toBe(ModuleLevel::Optional)
        ->and($module->status)->toBe(ModuleStatus::Active)
        ->and(Functionality::query()->where('module_id', $module->id)->orderBy('sort')->pluck('slug')->all())
        ->toBe(['stores', 'inventory', 'lots'])
        ->and(Functionality::query()->where('slug', 'stores')->where('status', '!=', FunctionalityStatus::Active)->exists())->toBeFalse()
        ->and(Functionality::query()->where('slug', 'inventory')->where('status', '!=', FunctionalityStatus::Active)->exists())->toBeFalse()
        ->and(Functionality::query()->where('slug', 'lots')->where('status', '!=', FunctionalityStatus::Active)->exists())->toBeFalse();

    $names = Permission::query()->pluck('name');

    foreach ([...storesPermissions(), ...inventoryPermissions(), ...lotsPermissions()] as $permission) {
        expect($names)->toContain($permission);
    }

    $acme = Company::query()->where('slug', 'acme')->firstOrFail();
    expect(CompanyModuleAuthorization::query()->withoutGlobalScope('company')->where('company_id', $acme->id)->where('module_id', $module->id)->exists())->toBeFalse();
});

it('menú Stocks incluye Almacenes con href /admin/stocks/stores', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::query()->where('slug', 'acme')->firstOrFail();

    $sa = User::factory()->create();
    $sa->assignRole(Role::SUPER_ADMIN);
    actingWithCompany($sa, $company);

    expect(collect(app(MenuBuilder::class)->forUser($sa))->pluck('slug'))->not->toContain('stocks');

    enableModuleForCompany($company, 'stocks');

    $entry = collect(app(MenuBuilder::class)->forUser($sa))->firstWhere('slug', 'stocks');
    $items = collect($entry['functionalities'] ?? [])->keyBy('slug');

    expect($items->has('stores'))->toBeTrue()
        ->and($items->has('inventory'))->toBeTrue()
        ->and($items->has('lots'))->toBeTrue()
        ->and($items->keys()->all())->toBe(['stores', 'inventory', 'lots'])
        ->and($items['stores']['href'])->toBe(route('stocks.stores.index', absolute: false))
        ->and($items['stores']['href'])->toBe('/admin/stocks/stores')
        ->and($items['inventory']['href'])->toBe('/admin/stocks/inventory')
        ->and($items['lots']['href'])->toBe('/admin/stocks/lots');

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(['stocks.access', 'stores.view']);
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    $entry = collect(app(MenuBuilder::class)->forUser($user))->firstWhere('slug', 'stocks');
    expect(collect($entry['functionalities'])->pluck('slug')->all())->toBe(['stores']);

    $lotsUser = User::factory()->create(['status' => true]);
    actingWithCompany($lotsUser, $company);
    setPermissionsTeamId($company->id);
    $lotsUser->givePermissionTo(['stocks.access', 'lots.view']);
    $lotsUser->unsetRelation('roles');
    $lotsUser->unsetRelation('permissions');

    $lotsEntry = collect(app(MenuBuilder::class)->forUser($lotsUser))->firstWhere('slug', 'stocks');
    expect(collect($lotsEntry['functionalities'])->pluck('slug')->all())->toBe(['lots'])
        ->and(collect($lotsEntry['functionalities'])->firstWhere('slug', 'lots')['href'])->toBe('/admin/stocks/lots');

    $user->revokePermissionTo('stocks.access');
    $user->unsetRelation('permissions');
    expect(collect(app(MenuBuilder::class)->forUser($user))->pluck('slug'))->not->toContain('stocks');

    app(DisableModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());
    expect(collect(app(MenuBuilder::class)->forUser($sa))->pluck('slug'))->not->toContain('stocks');
});

it('manager de una company autorizada recibe los permisos de stores', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::factory()->create();
    app(AuthorizeModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());
    app(SyncManagerPermissionsForCompany::class)->handle($company);

    setPermissionsTeamId($company->id);
    $manager = Role::query()->where('name', 'manager')->where('company_id', $company->id)->firstOrFail();

    foreach ([...storesPermissions(), ...inventoryPermissions(), ...lotsPermissions()] as $permission) {
        expect($manager->hasPermissionTo($permission))->toBeTrue();
    }
});

it('Optional stocks no queda encendido solo por autorizar hasta Enable', function () {
    $this->seed(AdminCatalogSeeder::class);
    $company = Company::factory()->create();
    $module = Module::query()->where('slug', 'stocks')->firstOrFail();

    app(AuthorizeModuleForCompany::class)->handle($company, $module);

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(storesPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get(route('stocks.stores.index'))->assertForbidden();

    enableModuleForCompany($company, 'stocks');
    $this->get(route('stocks.stores.index'))->assertOk();
});

dataset('stores routes', [
    'index' => ['stocks.stores.index', 'stores.view'],
    'table' => ['stocks.stores.table', 'stores.view'],
    'create' => ['stocks.stores.create', 'stores.create'],
]);

it('V-21 bloquea stores si stocks no está autorizado', function (string $route) {
    ensureStocksCatalog();
    $company = Company::factory()->create();

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(storesPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get(route($route))->assertForbidden();
})->with('stores routes');

it('V-21 bloquea stores si stocks está Inactive', function (string $route) {
    $company = Company::factory()->create();
    actingStoresUser($company);

    Module::query()->where('slug', 'stocks')->update(['status' => ModuleStatus::Inactive]);

    $this->get(route($route))->assertForbidden();
})->with('stores routes');

it('V-21 niega stores sin permiso', function (string $route, string $permission) {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);

    $user->revokePermissionTo($permission);
    $user->unsetRelation('permissions');

    $this->get(route($route))->assertForbidden();
})->with('stores routes');

it('V-21 permite stores con capas y permiso', function (string $route) {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $this->get(route($route))->assertOk();
})->with('stores routes');

it('V-21 bloquea stores si stocks está apagado para la company', function (string $route) {
    $company = Company::factory()->create();
    actingStoresUser($company);

    app(DisableModuleForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->get(route($route))->assertForbidden();
})->with('stores routes');

it('RealignMenuCatalog deja lots tras inventory y es idempotente', function () {
    $this->seed(AdminCatalogSeeder::class);

    Functionality::query()->where('slug', 'lots')->delete();

    app(RealignMenuCatalog::class)->handle();
    app(RealignMenuCatalog::class)->handle();

    $module = Module::query()->where('slug', 'stocks')->firstOrFail();
    $slugs = Functionality::query()->where('module_id', $module->id)->orderBy('sort')->pluck('slug')->all();

    expect($slugs)->toBe(['stores', 'inventory', 'lots'])
        ->and(Functionality::query()->where('slug', 'lots')->where('status', FunctionalityStatus::Active)->exists())->toBeTrue();
});

it('revocar autorización de stocks deniega el Index', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    app(RevokeModuleAuthorizationForCompany::class)->handle($company, Module::query()->where('slug', 'stocks')->firstOrFail());

    $this->get(route('stocks.stores.index'))->assertForbidden();
});
