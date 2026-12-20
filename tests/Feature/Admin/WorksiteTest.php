<?php

use App\Domains\Admin\Actions\CreateWorksite;
use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Services\MenuBuilder;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

/**
 * @param  list<string>|null  $permissions  null = acceso completo a `worksites.*`
 */
function actingWorksiteUser(Company $company, ?array $permissions = null): User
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
    $names = array_merge(['companies.access'], $permissions ?? [
        'worksites.view',
        'worksites.viewAny',
        'worksites.create',
        'worksites.update',
        'worksites.delete',
    ]);
    $user->givePermissionTo(
        collect($names)->map(fn (string $name) => Permission::findOrCreate($name))->all(),
    );
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    return $user;
}

it('esquema maestro Company-owned sin FK a customer_providers ni rates', function () {
    foreach (['company_id', 'name', 'slug', 'billing_center', 'status', 'deleted_at'] as $column) {
        expect(Schema::hasColumn('worksites', $column))->toBeTrue();
    }

    foreach (['customer_provider_id', 'provider_id', 'discount_rates', 'margin_rate'] as $column) {
        expect(Schema::hasColumn('worksites', $column))->toBeFalse();
    }

    $row = Worksite::factory()->create();

    expect($row->billing_center)->toBeFalse()
        ->and($row->status)->toBe(WorksiteStatus::Active)
        ->and($row->company)->toBeInstanceOf(Company::class);
});

it('CRUD worksites en la company de sesión con slug, billing_center y Auditable', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingWorksiteUser($company);

    $this->post(route('admin.worksites.store'), [
        'name' => 'Obra Puerto',
        'billing_center' => true,
    ])->assertRedirect();

    $row = Worksite::query()->where('name', 'Obra Puerto')->firstOrFail();
    expect($row->company_id)->toBe($company->id)
        ->and($row->slug)->toBe('obra-puerto')
        ->and($row->billing_center)->toBeTrue()
        ->and($row->status)->toBe(WorksiteStatus::Active)
        ->and($row->created_by)->toBe($user->id);

    $this->put(route('admin.worksites.update', $row), [
        'name' => 'Obra Puerto Norte',
        'billing_center' => false,
        'status' => WorksiteStatus::Inactive->value,
    ])->assertRedirect();

    $row->refresh();
    expect($row->slug)->toBe('obra-puerto-norte')
        ->and($row->billing_center)->toBeFalse()
        ->and($row->status)->toBe(WorksiteStatus::Inactive)
        ->and($row->updated_by)->toBe($user->id);

    $this->patchJson(route('admin.worksites.status', $row), [
        'status' => WorksiteStatus::Active->value,
    ])->assertOk()
        ->assertJson(['status' => 'active']);

    $this->getJson(route('admin.worksites.table'))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Obra Puerto Norte')
        ->assertJsonPath('data.0.billing_center', false)
        ->assertJsonMissingPath('data.0.discount_rates')
        ->assertJsonMissingPath('data.0.margin_rate');

    $this->delete(route('admin.worksites.destroy', $row))
        ->assertRedirect(route('admin.worksites.index'));

    expect(Worksite::query()->whereKey($row->id)->exists())->toBeFalse()
        ->and(Worksite::withTrashed()->whereKey($row->id)->exists())->toBeTrue();
});

it('slug único por company considerando soft-deleted', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteUser($company);
    $create = app(CreateWorksite::class);

    $first = $create->handle(['name' => 'Obra Centro']);
    $first->delete();
    $second = $create->handle(['name' => 'Obra Centro']);

    expect($second->slug)->not->toBe($first->slug)
        ->and($second->slug)->toStartWith('obra-centro');

    $renamed = Worksite::factory()->create(['company_id' => $company->id, 'name' => 'Otra', 'slug' => 'otra']);
    $this->put(route('admin.worksites.update', $renamed), [
        'name' => 'Obra Centro',
        'status' => WorksiteStatus::Active->value,
    ])->assertRedirect();

    expect($renamed->fresh()->slug)->not->toBeIn([$first->slug, $second->slug]);

    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    withCurrentCompany($other);
    expect($create->handle(['name' => 'Obra Centro'])->slug)->toBe('obra-centro');
});

it('admite varios billing_center activos en la misma company', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteUser($company);

    $this->post(route('admin.worksites.store'), ['name' => 'CC Uno', 'billing_center' => true])
        ->assertSessionHasNoErrors();
    $this->post(route('admin.worksites.store'), ['name' => 'CC Dos', 'billing_center' => true])
        ->assertSessionHasNoErrors();

    expect(Worksite::query()->where('billing_center', true)->where('status', WorksiteStatus::Active)->count())
        ->toBe(2);
});

it('valida name requerido y status del enum', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteUser($company);

    $this->from(route('admin.worksites.create'))
        ->post(route('admin.worksites.store'), [
            'name' => '',
            'status' => 'archived',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['name', 'status']);

    expect(Worksite::query()->count())->toBe(0);
});

it('aísla worksites entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $own = Worksite::factory()->create(['company_id' => $companyA->id, 'name' => 'Obra A']);
    $foreign = Worksite::factory()->create(['company_id' => $companyB->id, 'name' => 'Obra B']);

    actingWorksiteUser($companyA);

    expect(Worksite::query()->pluck('id')->all())
        ->toContain($own->id)
        ->not->toContain($foreign->id);

    $this->get(route('admin.worksites.edit', $foreign))->assertNotFound();
    $this->put(route('admin.worksites.update', $foreign), [
        'name' => 'Hacked',
        'status' => WorksiteStatus::Active->value,
    ])->assertNotFound();
    $this->patchJson(route('admin.worksites.status', $foreign))->assertNotFound();
    $this->delete(route('admin.worksites.destroy', $foreign))->assertNotFound();

    $this->getJson(route('admin.worksites.table'))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Obra A'])
        ->assertJsonMissing(['name' => 'Obra B']);

    expect($foreign->fresh()->name)->toBe('Obra B')
        ->and($foreign->fresh()->trashed())->toBeFalse();
});

it('menú Empresas muestra Centros de coste inmediatamente después de Centros de trabajo (V-08)', function () {
    $this->seed(AdminCatalogSeeder::class);
    app(RealignMenuCatalog::class)->handle();

    $company = Company::query()->where('slug', 'acme')->firstOrFail();
    $user = User::factory()->create();
    $user->assignRole(Role::SUPER_ADMIN);
    actingWithCompany($user, $company);

    $menu = app(MenuBuilder::class)->forUser($user);
    $empresas = collect($menu)->firstWhere('slug', 'companies');
    $slugs = collect($empresas['functionalities'] ?? [])->pluck('slug')->values();
    $item = collect($empresas['functionalities'] ?? [])->firstWhere('slug', 'worksites');

    expect($slugs->search('worksites'))->toBe($slugs->search('workplaces') + 1)
        ->and($item['href'])->toBe(route('admin.worksites.index', absolute: false))
        ->and($item['href'])->toBe('/admin/companies/worksites')
        ->and($item['label'])->toBe(__('centros_de_coste'))
        ->and(__('centros_de_coste', [], 'es'))->toBe('Centros de coste');
});

it('usuario con companies.access y worksites.view abre el Index desde el menú', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $this->seed(AdminCatalogSeeder::class);
    $user = actingWorksiteUser($company, ['worksites.view']);

    $empresas = collect(app(MenuBuilder::class)->forUser($user))->firstWhere('slug', 'companies');
    $item = collect($empresas['functionalities'] ?? [])->firstWhere('slug', 'worksites');

    expect($item)->not->toBeNull();

    $this->get($item['href'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Worksites/Index'));
});

it('permisos worksites.* gobiernan el CRUD (V-07)', function () {
    $this->seed(AdminCatalogSeeder::class);
    app(RealignMenuCatalog::class)->handle();

    foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
        expect(Permission::query()->where('name', "worksites.{$ability}")->exists())->toBeTrue();
    }

    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $row = Worksite::factory()->create(['company_id' => $company->id]);

    actingWorksiteUser($company, []);
    $this->get(route('admin.worksites.index'))->assertForbidden();
    $this->getJson(route('admin.worksites.table'))->assertForbidden();

    actingWorksiteUser($company, ['worksites.view', 'worksites.viewAny']);
    $this->get(route('admin.worksites.index'))->assertOk();
    $this->get(route('admin.worksites.create'))->assertForbidden();
    $this->post(route('admin.worksites.store'), ['name' => 'X'])->assertForbidden();
    $this->put(route('admin.worksites.update', $row), [
        'name' => 'X',
        'status' => WorksiteStatus::Active->value,
    ])->assertForbidden();
    $this->patchJson(route('admin.worksites.status', $row))->assertForbidden();
    $this->delete(route('admin.worksites.destroy', $row))->assertForbidden();

    expect($row->fresh()->trashed())->toBeFalse();
});

it('Index/Create/Edit Inertia sin UI de tarifas', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteUser($company);
    $row = Worksite::factory()->billingCenter()->create(['company_id' => $company->id, 'name' => 'CC Beta']);

    $this->get(route('admin.worksites.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Worksites/Index'));

    $this->get(route('admin.worksites.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Worksites/Create'));

    $this->get(route('admin.worksites.edit', $row))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Worksites/Edit')
            ->where('worksite.name', 'CC Beta')
            ->where('worksite.billing_center', true)
            ->where('worksite.created_by_name', auth()->user()?->name)
            ->where('worksite.updated_by_name', auth()->user()?->name)
            ->missing('worksite.discount_rates')
            ->missing('worksite.margin_rate')
            ->missing('assigned_tariffs')
            ->missing('tariff_options')
            ->missing('can.manage_tariffs'));

    $this->getJson(route('admin.worksites.table', [
        'filter' => [
            ['field' => 'billing_center', 'type' => '=', 'value' => 'true'],
            ['field' => 'status', 'type' => '=', 'value' => 'active'],
        ],
    ]))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'CC Beta');

    expect(Route::has('admin.customers.worksites.table'))->toBeTrue()
        ->and(file_exists(resource_path('js/Pages/Admin/Customers/Worksites')))->toBeFalse();

    $form = (string) file_get_contents(resource_path('js/Pages/Admin/Worksites/components/WorksiteForm.tsx'));
    $editCustomer = (string) file_get_contents(resource_path('js/Pages/Admin/Customers/Edit.tsx'));
    $editMaster = (string) file_get_contents(resource_path('js/Pages/Admin/Worksites/Edit.tsx'));
    expect($form)->not->toContain('discount_rates')
        ->and($form)->not->toContain('margin_rate')
        ->and($form)->toContain('FormHelpScope')
        ->and($editCustomer)->toContain('CommercialLinkWorksitesTab')
        ->and($editMaster)->not->toContain('WorksiteTariffsPanel')
        ->and($editMaster)->not->toContain('assigned_tariffs')
        ->and($editMaster)->not->toContain("id: 'tariffs'");
});
