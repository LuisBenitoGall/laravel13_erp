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
use App\Domains\Catalog\Models\Tariff;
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

it('el seeder registra tariffs bajo products con permisos', function () {
    $this->seed(AdminCatalogSeeder::class);

    $module = Module::query()->where('slug', 'products')->firstOrFail();

    expect(Functionality::query()->where('module_id', $module->id)->pluck('slug')->all())
        ->toContain('catalogue')
        ->toContain('families')
        ->toContain('categories')
        ->toContain('tags')
        ->toContain('tariffs')
        ->toContain('profit-margins')
        ->toContain('product-patterns')
        ->and(Functionality::query()->where('slug', 'tariffs')->where('status', '!=', FunctionalityStatus::Active)->exists())->toBeFalse();

    $names = Permission::query()->pluck('name');

    foreach (tariffsPermissions() as $permission) {
        expect($names)->toContain($permission);
    }
});

it('menú Catálogo incluye Tarifas con href /products/tariffs y orden tags→tariffs→patrones', function () {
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
    $bySlug = $items->keyBy('slug');
    $slugs = $items->pluck('slug')->all();

    $locale = app()->getLocale();
    $tariffs = Functionality::query()->where('slug', 'tariffs')->firstOrFail();
    $expectedLabel = ['es' => 'Tarifas', 'en' => 'Tariffs', 'ca' => 'Tarifes'][$locale] ?? 'Tarifas';
    $tariffsLabel = $tariffs->getTranslation('label', $locale)
        ?: $tariffs->getTranslation('label', 'es')
        ?: 'Tarifas';

    expect($bySlug->has('tariffs'))->toBeTrue()
        ->and($bySlug['tariffs']['label'])->toBe($tariffsLabel)
        ->and($tariffsLabel)->toBe($expectedLabel)
        ->and($bySlug['tariffs']['href'])->toBe(route('products.tariffs.index', absolute: false))
        ->and($slugs)->toBe(['catalogue', 'families', 'categories', 'tags', 'tariffs', 'profit-margins', 'product-patterns']);

    $tagsPos = array_search('tags', $slugs, true);
    $tariffsPos = array_search('tariffs', $slugs, true);
    $marginsPos = array_search('profit-margins', $slugs, true);
    $patternsPos = array_search('product-patterns', $slugs, true);

    expect($tagsPos)->toBeInt()
        ->and($tariffsPos)->toBeInt()
        ->and($marginsPos)->toBeInt()
        ->and($patternsPos)->toBeInt()
        ->and($tagsPos)->toBeLessThan($tariffsPos)
        ->and($tariffsPos)->toBeLessThan($marginsPos)
        ->and($marginsPos)->toBeLessThan($patternsPos);

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(['products.access', 'catalogue.view']);
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    $entry = collect(app(MenuBuilder::class)->forUser($user))->firstWhere('slug', 'products');
    expect(collect($entry['functionalities'])->pluck('slug')->all())
        ->toContain('catalogue')
        ->not->toContain('tariffs');
});

it('manager recibe permisos tariffs.*', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::factory()->create();
    enableModuleForCompany($company, 'products');
    app(SyncManagerPermissionsForCompany::class)->handle($company);

    setPermissionsTeamId($company->id);
    $manager = Role::query()->where('name', 'manager')->where('company_id', $company->id)->firstOrFail();

    foreach (tariffsPermissions() as $permission) {
        expect($manager->hasPermissionTo($permission))->toBeTrue();
    }
});

dataset('tariffs routes', [
    'index' => ['products.tariffs.index', 'tariffs.view'],
    'table' => ['products.tariffs.table', 'tariffs.view'],
    'create' => ['products.tariffs.create', 'tariffs.create'],
]);

it('V-21 bloquea tariffs si products no está autorizado', function (string $route) {
    ensureTariffsCatalog();
    $company = Company::factory()->create();

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(tariffsPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get(route($route))->assertForbidden();
})->with('tariffs routes');

it('V-21 bloquea tariffs si products está Inactive', function (string $route) {
    $company = Company::factory()->create();
    actingTariffsUser($company);

    Module::query()->where('slug', 'products')->update(['status' => ModuleStatus::Inactive]);

    $this->get(route($route))->assertForbidden();
})->with('tariffs routes');

it('V-21 niega tariffs sin permiso', function (string $route, string $permission) {
    $company = Company::factory()->create();
    $user = actingTariffsUser($company);

    $user->revokePermissionTo($permission);
    $user->unsetRelation('permissions');

    $this->get(route($route))->assertForbidden();
})->with('tariffs routes');

it('V-21 permite tariffs con capas y permiso', function (string $route) {
    $company = Company::factory()->create();
    actingTariffsUser($company);

    $this->get(route($route))->assertOk();
})->with('tariffs routes');

it('V-21 cubre options Premium de tarifa', function () {
    $company = Company::factory()->create();
    $user = actingTariffsUser($company);
    $tariff = Tariff::factory()->create(['company_id' => $company->id]);

    $this->get(route('products.tariffs.premium-products.options', $tariff))->assertOk();

    $user->revokePermissionTo('tariffs.update');
    $user->unsetRelation('permissions');
    $this->get(route('products.tariffs.premium-products.options', $tariff))->assertForbidden();

    $user->givePermissionTo(Permission::findOrCreate('tariffs.update'));
    $user->unsetRelation('permissions');

    Module::query()->where('slug', 'products')->update(['status' => ModuleStatus::Inactive]);
    $this->get(route('products.tariffs.premium-products.options', $tariff))->assertForbidden();
});
