<?php

use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Actions\SyncManagerPermissionsForCompany;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Services\MenuBuilder;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

/**
 * Miembro de $company con Module `companies` (Basic) y los permisos dados.
 *
 * @param  list<string>  $permissions
 */
function actingCommercialPatternsUser(Company $company, array $permissions): User
{
    if (! Module::query()->where('slug', 'companies')->exists()) {
        Module::factory()->create([
            'slug' => 'companies',
            'level' => ModuleLevel::Basic,
            'status' => ModuleStatus::Active,
        ]);
    }
    enableModuleForCompany($company, 'companies');

    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);

    setPermissionsTeamId($company->id);
    $user->givePermissionTo(
        collect(['companies.access', ...$permissions])
            ->map(fn (string $name) => Permission::findOrCreate($name))
            ->all(),
    );
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    return $user;
}

/** @return list<string> */
function patternPermissions(string $functionality): array
{
    return array_map(
        fn (string $ability) => "{$functionality}.{$ability}",
        ['view', 'viewAny', 'create', 'update', 'delete'],
    );
}

dataset('commercial pattern catalogs', [
    'clientes' => [NumberingDocType::Customer, '/admin/companies/customer-patterns', 'Admin/CustomerPatterns'],
    'proveedores' => [NumberingDocType::Provider, '/admin/companies/provider-patterns', 'Admin/ProviderPatterns'],
]);

it('CRUD de patrones: alta con doc_type propio, edit de meta, segmentos inmutables y soft delete', function (NumberingDocType $docType, string $baseUrl, string $page) {
    $company = Company::factory()->create();
    $user = actingCommercialPatternsUser($company, patternPermissions($docType->functionalitySlug()));

    $this->get($baseUrl)->assertOk()->assertInertia(fn ($inertia) => $inertia->component("{$page}/Index"));
    $this->get("{$baseUrl}/create")
        ->assertOk()
        ->assertInertia(fn ($inertia) => $inertia->component("{$page}/Create")->where('limits.max_segments', 8));

    $this->post($baseUrl, [
        'name' => 'Clientes CLI',
        'status' => 'active',
        'segments' => [
            ['type' => 'text', 'value' => 'CLI-'],
            ['type' => 'digits', 'width' => 4],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $pattern = NumberingPattern::query()->where('name', 'Clientes CLI')->firstOrFail();

    expect($pattern->doc_type)->toBe($docType)
        ->and($pattern->company_id)->toBe($company->id)
        ->and($pattern->status)->toBe(NumberingPatternStatus::Active)
        ->and($pattern->created_by)->toBe($user->id);

    $this->get("{$baseUrl}/table")
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.preview', 'CLI-0001');

    $this->get("{$baseUrl}/{$pattern->id}/edit")
        ->assertOk()
        ->assertInertia(fn ($inertia) => $inertia->component("{$page}/Edit")->where('pattern.id', $pattern->id));

    $this->put("{$baseUrl}/{$pattern->id}", [
        'name' => 'Otro',
        'status' => 'active',
        'segments' => [['type' => 'digits', 'width' => 2]],
    ])->assertSessionHasErrors(['segments']);

    $this->put("{$baseUrl}/{$pattern->id}", [
        'name' => 'Clientes',
        'status' => 'inactive',
        'is_default' => true,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($pattern->fresh()->name)->toBe('Clientes')
        ->and($pattern->fresh()->is_default)->toBeTrue()
        ->and($pattern->fresh()->segments)->toBe([
            ['type' => 'text', 'value' => 'CLI-'],
            ['type' => 'digits', 'width' => 4],
        ]);

    $this->delete("{$baseUrl}/{$pattern->id}")->assertRedirect($baseUrl);

    expect(NumberingPattern::query()->whereKey($pattern->id)->exists())->toBeFalse()
        ->and(NumberingPattern::withTrashed()->whereKey($pattern->id)->exists())->toBeTrue();
})->with('commercial pattern catalogs');

it('rechaza patrones sin segmento de dígitos', function (NumberingDocType $docType, string $baseUrl) {
    actingCommercialPatternsUser(Company::factory()->create(), patternPermissions($docType->functionalitySlug()));

    $this->post($baseUrl, [
        'name' => 'Sin dígitos',
        'segments' => [['type' => 'text', 'value' => 'X']],
    ])->assertSessionHasErrors(['segments']);

    expect(NumberingPattern::query()->count())->toBe(0);
})->with('commercial pattern catalogs');

it('cada CRUD solo lista y opera su doc_type', function () {
    $company = Company::factory()->create();
    actingCommercialPatternsUser($company, [
        ...patternPermissions('customer-patterns'),
        ...patternPermissions('provider-patterns'),
    ]);

    $product = NumberingPattern::factory()->for($company)->create(['name' => 'Producto']);
    $customer = NumberingPattern::factory()->for($company)->ofDocType(NumberingDocType::Customer)->create(['name' => 'Cliente']);
    $provider = NumberingPattern::factory()->for($company)->ofDocType(NumberingDocType::Provider)->create(['name' => 'Proveedor']);

    $this->get('/admin/companies/customer-patterns/table')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $customer->id);
    $this->get('/admin/companies/provider-patterns/table')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $provider->id);

    $this->get("/admin/companies/customer-patterns/{$provider->id}/edit")->assertNotFound();
    $this->get("/admin/companies/customer-patterns/{$product->id}/edit")->assertNotFound();
    $this->delete("/admin/companies/provider-patterns/{$customer->id}")->assertNotFound();

    expect(NumberingPattern::query()->whereKey($customer->id)->exists())->toBeTrue();
});

it('los permisos de un tipo no abren el CRUD del otro', function () {
    $company = Company::factory()->create();
    $provider = NumberingPattern::factory()->for($company)->ofDocType(NumberingDocType::Provider)->create();
    actingCommercialPatternsUser($company, patternPermissions('customer-patterns'));

    $this->get('/admin/companies/customer-patterns')->assertOk();
    $this->get('/admin/companies/provider-patterns')->assertForbidden();
    $this->post('/admin/companies/provider-patterns', [
        'name' => 'X',
        'segments' => [['type' => 'digits', 'width' => 3]],
    ])->assertForbidden();
    $this->put("/admin/companies/provider-patterns/{$provider->id}", ['name' => 'X', 'status' => 'active'])
        ->assertForbidden();
});

it('aísla patrones entre companies (R-TEN-05)', function (NumberingDocType $docType, string $baseUrl) {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    $patternA = NumberingPattern::factory()->for($companyA)->ofDocType($docType)->create(['name' => 'Patrón A']);
    $patternB = NumberingPattern::factory()->for($companyB)->ofDocType($docType)->create(['name' => 'Patrón B']);

    actingCommercialPatternsUser($companyA, patternPermissions($docType->functionalitySlug()));

    $this->get("{$baseUrl}/table")
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $patternA->id);

    $this->get("{$baseUrl}/{$patternB->id}/edit")->assertNotFound();
    $this->put("{$baseUrl}/{$patternB->id}", ['name' => 'Hacked', 'status' => 'active'])->assertNotFound();
    $this->delete("{$baseUrl}/{$patternB->id}")->assertNotFound();

    expect(NumberingPattern::withoutGlobalScope('company')->find($patternB->id)->name)->toBe('Patrón B');
})->with('commercial pattern catalogs');

it('responde 403 sin permisos del CRUD de patrones', function (NumberingDocType $docType, string $baseUrl) {
    $company = Company::factory()->create();
    $pattern = NumberingPattern::factory()->for($company)->ofDocType($docType)->create();
    actingCommercialPatternsUser($company, ['customers.view', 'customers.update', 'providers.view', 'providers.update']);

    $this->get($baseUrl)->assertForbidden();
    $this->get("{$baseUrl}/table")->assertForbidden();
    $this->get("{$baseUrl}/create")->assertForbidden();
    $this->post($baseUrl, ['name' => 'X', 'segments' => [['type' => 'digits', 'width' => 3]]])->assertForbidden();
    $this->get("{$baseUrl}/{$pattern->id}/edit")->assertForbidden();
    $this->put("{$baseUrl}/{$pattern->id}", ['name' => 'X', 'status' => 'active'])->assertForbidden();
    $this->delete("{$baseUrl}/{$pattern->id}")->assertForbidden();
})->with('commercial pattern catalogs');

it('bloquea los patrones si el Module companies está Inactive', function (NumberingDocType $docType, string $baseUrl) {
    $company = Company::factory()->create();
    actingCommercialPatternsUser($company, patternPermissions($docType->functionalitySlug()));

    Module::query()->where('slug', 'companies')->update(['status' => ModuleStatus::Inactive]);

    $this->get($baseUrl)->assertForbidden();
})->with('commercial pattern catalogs');

// ── V-07 / V-08 ─────────────────────────────────────────────────────────

it('V-07: el seed registra customer-patterns y provider-patterns bajo companies con permisos y manager', function () {
    $this->seed(AdminCatalogSeeder::class);

    $module = Module::query()->where('slug', 'companies')->firstOrFail();

    foreach (['customer-patterns', 'provider-patterns'] as $slug) {
        expect(Functionality::query()->where('slug', $slug)->value('module_id'))->toBe($module->id);

        foreach (patternPermissions($slug) as $permission) {
            expect(Permission::query()->where('name', $permission)->exists())->toBeTrue();
        }
    }

    $company = Company::factory()->create();
    enableModuleForCompany($company, 'companies');
    app(SyncManagerPermissionsForCompany::class)->handle($company);

    setPermissionsTeamId($company->id);
    $manager = Role::query()->where('name', 'manager')->where('company_id', $company->id)->firstOrFail();

    foreach ([...patternPermissions('customer-patterns'), ...patternPermissions('provider-patterns')] as $permission) {
        expect($manager->hasPermissionTo($permission))->toBeTrue();
    }
});

it('V-08: menú Empresas ordena customers → customer-patterns → providers → provider-patterns con href /admin', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::query()->where('slug', 'acme')->first()
        ?? Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = User::factory()->create();
    $user->assignRole(Role::SUPER_ADMIN);
    actingWithCompany($user, $company);

    $items = collect(collect(app(MenuBuilder::class)->forUser($user))->firstWhere('slug', 'companies')['functionalities']);
    $slugs = $items->pluck('slug')->values()->all();
    $position = fn (string $slug) => array_search($slug, $slugs, true);

    expect($position('customer-patterns'))->toBe($position('customers') + 1)
        ->and($position('providers'))->toBe($position('customer-patterns') + 1)
        ->and($position('provider-patterns'))->toBe($position('providers') + 1)
        ->and($items->firstWhere('slug', 'customer-patterns')['href'])->toBe('/admin/companies/customer-patterns')
        ->and($items->firstWhere('slug', 'provider-patterns')['href'])->toBe('/admin/companies/provider-patterns');
});

it('V-08: el ítem de patrones exige su .view además del comodín del módulo', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingCommercialPatternsUser($company, ['customers.view', 'customer-patterns.view']);

    $slugs = collect(collect(app(MenuBuilder::class)->forUser($user))->firstWhere('slug', 'companies')['functionalities'] ?? [])
        ->pluck('slug')
        ->all();

    expect($slugs)->toContain('customers')
        ->toContain('customer-patterns')
        ->not->toContain('provider-patterns');
});

it('Realign coloca las Functionalities nuevas tras su predecesora sin pisar sort existentes', function () {
    app(RealignMenuCatalog::class)->handle();

    $sorts = fn () => Functionality::query()
        ->whereIn('slug', ['customers', 'customer-patterns', 'providers', 'provider-patterns', 'company-settings', 'company-sectors'])
        ->pluck('sort', 'slug');

    // Catálogo previo al change: sin patrones y sort provisionado con el mapa anterior.
    Functionality::query()->whereIn('slug', ['customer-patterns', 'provider-patterns'])->update(['sort' => null]);
    Functionality::query()->where('slug', 'providers')->update(['sort' => 70]);
    Functionality::query()->where('slug', 'company-settings')->update(['sort' => 80]);
    Functionality::query()->where('slug', 'company-sectors')->update(['sort' => 90]);

    app(RealignMenuCatalog::class)->handle();

    $after = $sorts();

    expect($after['customers'])->toBe(60)
        ->and($after['providers'])->toBe(70)
        ->and($after['company-settings'])->toBe(80)
        ->and($after['customer-patterns'])->toBeGreaterThan(60)->toBeLessThan(70)
        ->and($after['provider-patterns'])->toBeGreaterThan(70)->toBeLessThan(80);
});
