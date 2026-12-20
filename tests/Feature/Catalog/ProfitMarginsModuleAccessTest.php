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
use App\Domains\Catalog\Models\ProfitMargin;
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

it('el seeder registra profit-margins bajo products con permisos', function () {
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
        ->and(Functionality::query()->where('slug', 'profit-margins')->where('status', '!=', FunctionalityStatus::Active)->exists())->toBeFalse();

    $names = Permission::query()->pluck('name');

    foreach (profitMarginsPermissions() as $permission) {
        expect($names)->toContain($permission);
    }
});

it('menú Catálogo incluye Márgenes con href /products/profit-margins y orden tariffs→profit-margins→patrones', function () {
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
    $profitMargins = Functionality::query()->where('slug', 'profit-margins')->firstOrFail();
    $expectedLabel = [
        'es' => 'Márgenes de beneficio',
        'en' => 'Profit margins',
        'ca' => 'Marges de benefici',
    ][$locale] ?? 'Márgenes de beneficio';
    $profitMarginsLabel = $profitMargins->getTranslation('label', $locale)
        ?: $profitMargins->getTranslation('label', 'es')
        ?: 'Márgenes de beneficio';

    expect($bySlug->has('profit-margins'))->toBeTrue()
        ->and($bySlug['profit-margins']['label'])->toBe($profitMarginsLabel)
        ->and($profitMarginsLabel)->toBe($expectedLabel)
        ->and($bySlug['profit-margins']['href'])->toBe(route('products.profit-margins.index', absolute: false))
        ->and($slugs)->toBe(['catalogue', 'families', 'categories', 'tags', 'tariffs', 'profit-margins', 'product-patterns']);

    $tariffsPos = array_search('tariffs', $slugs, true);
    $marginsPos = array_search('profit-margins', $slugs, true);
    $patternsPos = array_search('product-patterns', $slugs, true);

    expect($tariffsPos)->toBeInt()
        ->and($marginsPos)->toBeInt()
        ->and($patternsPos)->toBeInt()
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
        ->not->toContain('profit-margins');
});

it('manager recibe permisos profit-margins.*', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::factory()->create();
    enableModuleForCompany($company, 'products');
    app(SyncManagerPermissionsForCompany::class)->handle($company);

    setPermissionsTeamId($company->id);
    $manager = Role::query()->where('name', 'manager')->where('company_id', $company->id)->firstOrFail();

    foreach (profitMarginsPermissions() as $permission) {
        expect($manager->hasPermissionTo($permission))->toBeTrue();
    }
});

dataset('profit-margins routes', [
    'index' => ['products.profit-margins.index', 'profit-margins.view'],
    'table' => ['products.profit-margins.table', 'profit-margins.view'],
    'create' => ['products.profit-margins.create', 'profit-margins.create'],
]);

it('V-21 bloquea profit-margins si products no está autorizado', function (string $route) {
    ensureProfitMarginsCatalog();
    $company = Company::factory()->create();

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);
    setPermissionsTeamId($company->id);
    $user->givePermissionTo(collect(profitMarginsPermissions())->map(fn ($n) => Permission::findOrCreate($n))->all());

    $this->get(route($route))->assertForbidden();
})->with('profit-margins routes');

it('V-21 bloquea profit-margins si products está Inactive', function (string $route) {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);

    Module::query()->where('slug', 'products')->update(['status' => ModuleStatus::Inactive]);

    $this->get(route($route))->assertForbidden();
})->with('profit-margins routes');

it('V-21 niega profit-margins sin permiso', function (string $route, string $permission) {
    $company = Company::factory()->create();
    $user = actingProfitMarginsUser($company);

    $user->revokePermissionTo($permission);
    $user->unsetRelation('permissions');

    $this->get(route($route))->assertForbidden();
})->with('profit-margins routes');

it('V-21 permite profit-margins con capas y permiso', function (string $route) {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);

    $this->get(route($route))->assertOk();
})->with('profit-margins routes');

it('V-21 cubre options Premium de margen', function () {
    $company = Company::factory()->create();
    $user = actingProfitMarginsUser($company);
    $margin = ProfitMargin::factory()->create(['company_id' => $company->id]);

    $this->get(route('products.profit-margins.premium-products.options', $margin))->assertOk();

    $user->revokePermissionTo('profit-margins.update');
    $user->unsetRelation('permissions');
    $this->get(route('products.profit-margins.premium-products.options', $margin))->assertForbidden();

    $user->givePermissionTo(Permission::findOrCreate('profit-margins.update'));
    $user->unsetRelation('permissions');

    Module::query()->where('slug', 'products')->update(['status' => ModuleStatus::Inactive]);
    $this->get(route('products.profit-margins.premium-products.options', $margin))->assertForbidden();
});
