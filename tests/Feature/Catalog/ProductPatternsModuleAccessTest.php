<?php

use App\Domains\Admin\Actions\RevokeModuleAuthorizationForCompany;
use App\Domains\Admin\Actions\SyncManagerPermissionsForCompany;
use App\Domains\Admin\Enums\FunctionalityStatus;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Services\MenuBuilder;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

it('el seeder registra product-patterns bajo products con permisos', function () {
    $this->seed(AdminCatalogSeeder::class);

    $module = Module::query()->where('slug', 'products')->firstOrFail();

    expect(Functionality::query()->where('module_id', $module->id)->pluck('slug')->all())
        ->toContain('catalogue')
        ->toContain('families')
        ->toContain('categories')
        ->toContain('tags')
        ->toContain('tariffs')
        ->toContain('product-patterns')
        ->and(Functionality::query()->where('slug', 'product-patterns')->where('status', '!=', FunctionalityStatus::Active)->exists())->toBeFalse();

    $names = Permission::query()->pluck('name');

    foreach (productPatternsPermissions() as $permission) {
        expect($names)->toContain($permission);
    }
});

it('menú Catálogo incluye Artículos patrones con href /admin/products/patterns', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::query()->where('slug', 'acme')->firstOrFail();
    $module = Module::query()->where('slug', 'products')->firstOrFail();

    $sa = User::factory()->create();
    $sa->assignRole(Role::SUPER_ADMIN);
    actingWithCompany($sa, $company);

    app(RevokeModuleAuthorizationForCompany::class)->handle($company, $module);
    enableModuleForCompany($company, 'products');

    $entry = collect(app(MenuBuilder::class)->forUser($sa))->firstWhere('slug', 'products');
    $items = collect($entry['functionalities'] ?? []);

    expect($items->pluck('slug')->all())
        ->toBe(['catalogue', 'families', 'categories', 'tags', 'tariffs', 'profit-margins', 'product-patterns'])
        ->and($items->firstWhere('slug', 'product-patterns')['href'])->toBe('/admin/products/patterns')
        ->and($items->firstWhere('slug', 'tariffs')['href'])->toBe('/admin/products/tariffs');

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(['products.access', 'catalogue.view']);
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    $entry = collect(app(MenuBuilder::class)->forUser($user))->firstWhere('slug', 'products');
    expect(collect($entry['functionalities'])->pluck('slug')->all())
        ->toContain('catalogue')
        ->not->toContain('product-patterns');
});

it('manager recibe permisos product-patterns.*', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::factory()->create();
    enableModuleForCompany($company, 'products');
    app(SyncManagerPermissionsForCompany::class)->handle($company);

    setPermissionsTeamId($company->id);
    $manager = Role::query()->where('name', 'manager')->where('company_id', $company->id)->firstOrFail();

    foreach (productPatternsPermissions() as $permission) {
        expect($manager->hasPermissionTo($permission))->toBeTrue();
    }
});

dataset('product patterns routes', [
    'index' => ['/admin/products/patterns', 'product-patterns.view'],
    'table' => ['/admin/products/patterns/table', 'product-patterns.view'],
    'create' => ['/admin/products/patterns/create', 'product-patterns.create'],
]);

it('V-21 bloquea patrones si products no está autorizado', function (string $uri) {
    ensureProductPatternsCatalog();
    $company = Company::factory()->create();

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(productPatternsPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get($uri)->assertForbidden();
})->with('product patterns routes');

it('V-21 bloquea patrones si products está Inactive', function (string $uri) {
    $company = Company::factory()->create();
    actingProductPatternsUser($company);

    Module::query()->where('slug', 'products')->update(['status' => ModuleStatus::Inactive]);

    $this->get($uri)->assertForbidden();
})->with('product patterns routes');

it('V-21 niega patrones sin permiso', function (string $uri, string $permission) {
    $company = Company::factory()->create();
    $user = actingProductPatternsUser($company);

    $user->revokePermissionTo($permission);
    $user->unsetRelation('permissions');

    $this->get($uri)->assertForbidden();
})->with('product patterns routes');

it('V-21 permite patrones con capas y permiso', function (string $uri) {
    $company = Company::factory()->create();
    actingProductPatternsUser($company);

    $this->get($uri)->assertOk();
})->with('product patterns routes');
