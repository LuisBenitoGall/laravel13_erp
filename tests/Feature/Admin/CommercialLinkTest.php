<?php

use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CompanyAccount;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Services\MenuBuilder;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
 * @param  list<string>  $permissions
 */
function actingCommercialUser(Company $company, array $permissions): User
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
function commercialPermissions(string $functionality): array
{
    return array_map(
        fn (string $ability) => "{$functionality}.{$ability}",
        ['view', 'viewAny', 'create', 'update', 'delete'],
    );
}

function allCommercialPermissions(): array
{
    return [...commercialPermissions('customers'), ...commercialPermissions('providers')];
}

// ── 2.1 CreateTutoredCompany ─────────────────────────────────────────────

it('CreateTutoredCompany crea Company tutelada sin cuenta SaaS, roles ni usuarios', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $rolesBefore = DB::table('roles')->count();
    $usersBefore = DB::table('user_companies')->count();

    $tutored = app(CreateTutoredCompany::class)->handle([
        'name' => 'Cliente Tutelado SL',
        'tradename' => 'Tutelado',
        'nif' => '12345678z',
    ], $acme);

    expect($tutored->tutored_by_company_id)->toBe($acme->id)
        ->and($tutored->parent_id)->toBeNull()
        ->and($tutored->status)->toBe(CompanyStatus::Active)
        ->and($tutored->nif)->toBe('12345678Z')
        ->and($tutored->slug)->not->toBe('')
        ->and($tutored->isTutored())->toBeTrue()
        ->and(CompanyAccount::query()->withoutGlobalScope('company')->where('company_id', $tutored->id)->exists())->toBeFalse()
        ->and(DB::table('user_companies')->count())->toBe($usersBefore)
        ->and(DB::table('roles')->count())->toBe($rolesBefore)
        ->and(DB::table('company_module_authorizations')->where('company_id', $tutored->id)->exists())->toBeFalse();
});

it('CreateTutoredCompany rechaza NIF duplicado', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    Company::factory()->create(['nif' => '12345678Z']);

    app(CreateTutoredCompany::class)->handle(['name' => 'Dup SL', 'nif' => '12345678Z'], $acme);
})->throws(ValidationException::class);

it('una Company con cuenta SaaS Active no es tutelada aunque tenga tutor', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $withAccount = Company::factory()->create(['tutored_by_company_id' => $acme->id]);

    expect($withAccount->isTutored())->toBeFalse()
        ->and($acme->isTutored())->toBeFalse();
});

// ── 2.2 Link cliente / proveedor ────────────────────────────────────────

it('alta nueva desde Create cliente: tutelada + vínculo b2b + redirect Edit', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());

    $response = $this->post(route('admin.customers.store'), [
        'name' => 'Nuevo Cliente SL',
        'tradename' => 'NuevoC',
        'nif' => '87654321X',
    ]);

    $tutored = Company::query()->where('nif', '87654321X')->firstOrFail();
    $row = CustomerProvider::query()->where('customer_id', $tutored->id)->firstOrFail();

    $response->assertRedirect(route('admin.customers.edit', $row));
    expect($tutored->tutored_by_company_id)->toBe($acme->id)
        ->and($tutored->isTutored())->toBeTrue()
        ->and($row->provider_id)->toBe($acme->id)
        ->and($row->b2b)->toBeTrue()
        ->and($row->b2c)->toBeFalse()
        ->and($row->pricing_mode)->toBe(CustomerPricingMode::None)
        ->and(CustomerProvider::query()->withoutGlobalScope('company')->count())->toBe(1);
});

it('checkbox also_provider crea la fila inversa en la misma TX; sin marcar solo una', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());
    $single = Company::factory()->create(['status' => CompanyStatus::Active]);
    $dual = Company::factory()->create(['status' => CompanyStatus::Active]);

    $this->post(route('admin.customers.store'), ['customer_id' => $single->id])->assertRedirect();
    expect(CustomerProvider::query()->withoutGlobalScope('company')
        ->where('provider_id', $single->id)->where('customer_id', $acme->id)->exists())->toBeFalse();

    $this->post(route('admin.customers.store'), [
        'customer_id' => $dual->id,
        'also_provider' => true,
    ])->assertRedirect();

    $forward = CustomerProvider::query()->withoutGlobalScope('company')
        ->where('provider_id', $acme->id)->where('customer_id', $dual->id)->first();
    $inverse = CustomerProvider::query()->withoutGlobalScope('company')
        ->where('provider_id', $dual->id)->where('customer_id', $acme->id)->first();

    expect($forward)->not->toBeNull()
        ->and($inverse)->not->toBeNull()
        ->and($inverse->b2b)->toBeTrue()
        ->and($inverse->b2c)->toBeFalse()
        ->and($inverse->pricing_mode)->toBe(CustomerPricingMode::None);
});

it('Create proveedor: fila provider=contraparte customer=sesión y also_customer', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());
    $supplier = Company::factory()->create(['status' => CompanyStatus::Active]);

    $response = $this->post(route('admin.providers.store'), [
        'provider_id' => $supplier->id,
        'also_customer' => true,
    ]);

    $row = CustomerProvider::query()->withoutGlobalScope('company')
        ->where('provider_id', $supplier->id)->where('customer_id', $acme->id)->firstOrFail();

    $response->assertRedirect(route('admin.providers.edit', $row->id));
    expect($row->b2b)->toBeTrue()
        ->and($row->b2c)->toBeFalse()
        ->and(CustomerProvider::query()->withoutGlobalScope('company')
            ->where('provider_id', $acme->id)->where('customer_id', $supplier->id)->exists())->toBeTrue();
});

it('Create proveedor con alta nueva crea tutelada vendedora sin cuenta', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());

    $this->post(route('admin.providers.store'), [
        'name' => 'Proveedor Tutelado SL',
        'nif' => '12345678Z',
    ])->assertRedirect();

    $tutored = Company::query()->where('nif', '12345678Z')->firstOrFail();

    expect($tutored->tutored_by_company_id)->toBe($acme->id)
        ->and($tutored->isTutored())->toBeTrue()
        ->and(CustomerProvider::query()->withoutGlobalScope('company')
            ->where('provider_id', $tutored->id)->where('customer_id', $acme->id)->exists())->toBeTrue();
});

it('NIF duplicado bloquea el alta (cliente y proveedor) y no crea nada', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());
    Company::factory()->create(['nif' => '12345678Z']);
    $companiesBefore = Company::query()->count();

    $this->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), ['name' => 'Dup SL', 'nif' => '12345678Z'])
        ->assertSessionHasErrors('nif');

    $this->from(route('admin.providers.create'))
        ->post(route('admin.providers.store'), ['name' => 'Dup SL', 'nif' => '12345678Z'])
        ->assertSessionHasErrors('nif');

    expect(Company::query()->count())->toBe($companiesBefore)
        ->and(CustomerProvider::query()->withoutGlobalScope('company')->count())->toBe(0);
});

it('XOR: selector y alta a la vez, o ninguno, se rechazan', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);

    $this->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), [
            'customer_id' => $other->id,
            'name' => 'Otra SL',
            'nif' => '87654321X',
        ])
        ->assertSessionHasErrors('customer_id');

    $this->from(route('admin.providers.create'))
        ->post(route('admin.providers.store'), [])
        ->assertSessionHasErrors(['name', 'nif']);

    expect(CustomerProvider::query()->withoutGlobalScope('company')->count())->toBe(0)
        ->and(Company::query()->where('nif', '87654321X')->exists())->toBeFalse();
});

it('duplicado vivo se rechaza y tras soft delete se restaura el vínculo', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);

    $this->post(route('admin.customers.store'), ['customer_id' => $other->id])->assertRedirect();
    $row = CustomerProvider::query()->where('customer_id', $other->id)->firstOrFail();

    $this->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), ['customer_id' => $other->id])
        ->assertSessionHasErrors('customer_id');

    $this->delete(route('admin.customers.destroy', $row))->assertRedirect(route('admin.customers.index'));
    expect(CustomerProvider::query()->whereKey($row->id)->exists())->toBeFalse()
        ->and(CustomerProvider::query()->withTrashed()->whereKey($row->id)->exists())->toBeTrue();

    $this->post(route('admin.customers.store'), ['customer_id' => $other->id])->assertRedirect();

    expect(CustomerProvider::query()->withTrashed()->where('customer_id', $other->id)->count())->toBe(1)
        ->and(CustomerProvider::query()->whereKey($row->id)->exists())->toBeTrue();
});

// ── 2.3 destroy soft delete ─────────────────────────────────────────────

it('destroy proveedor hace soft delete del vínculo', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCommercialUser($acme, allCommercialPermissions());
    $row = CustomerProvider::factory()->create([
        'provider_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'customer_id' => $acme->id,
    ]);

    $this->delete(route('admin.providers.destroy', $row->id))
        ->assertRedirect(route('admin.providers.index'));

    expect(CustomerProvider::query()->withoutGlobalScope('company')->whereKey($row->id)->exists())->toBeFalse()
        ->and(CustomerProvider::query()->withoutGlobalScope('company')->withTrashed()->whereKey($row->id)->exists())->toBeTrue();
});

// ── 2.4 R-TEN-05 clientes (provider_id) y proveedores (customer_id) ─────

it('R-TEN-05 proveedores: solo filas con customer_id = sesión (Index, Edit, destroy)', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'ACME']);
    $other = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'OtroTenant']);
    $x = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'X Cliente']);
    $y = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'Y Proveedor']);
    $z = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'Z Proveedor Ajeno']);

    $acmeSells = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $x->id]);
    $acmeBuys = CustomerProvider::factory()->create(['provider_id' => $y->id, 'customer_id' => $acme->id]);
    $foreign = CustomerProvider::factory()->create(['provider_id' => $z->id, 'customer_id' => $other->id]);

    actingCommercialUser($acme, allCommercialPermissions());

    $this->getJson(route('admin.providers.table'))
        ->assertOk()
        ->assertJsonFragment(['provider_name' => 'Y Proveedor'])
        ->assertJsonMissing(['provider_name' => 'Z Proveedor Ajeno'])
        ->assertJsonMissing(['id' => $acmeSells->id]);

    $this->getJson(route('admin.customers.table'))
        ->assertOk()
        ->assertJsonFragment(['customer_name' => 'X Cliente'])
        ->assertJsonMissing(['customer_name' => 'ACME']);

    $this->get(route('admin.providers.edit', $acmeBuys->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Providers/Edit')
            ->where('provider.provider_name', 'Y Proveedor')
            ->where('provider.b2b', true)
            ->where('can.delete', true));

    // Fila donde ACME vende ≠ proveedor; fila de otro tenant: 404 en ambos circuitos.
    $this->get(route('admin.providers.edit', $acmeSells->id))->assertNotFound();
    $this->get(route('admin.providers.edit', $foreign->id))->assertNotFound();
    $this->delete(route('admin.providers.destroy', $foreign->id))->assertNotFound();
    $this->get(route('admin.customers.edit', $acmeBuys))->assertNotFound();
    $this->delete(route('admin.customers.destroy', $foreign))->assertNotFound();

    expect(CustomerProvider::query()->withoutGlobalScope('company')->whereKey($foreign->id)->exists())->toBeTrue();
});

it('R-TEN-05 clientes: Create cliente no expone filas de otro provider en opciones ni crea cruzado', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    $linked = Company::factory()->create(['status' => CompanyStatus::Active]);
    $free = Company::factory()->create(['status' => CompanyStatus::Active]);
    CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $linked->id]);
    // Otro tenant ya vende a $free: no debe ocultarlo a ACME.
    CustomerProvider::factory()->create(['provider_id' => $other->id, 'customer_id' => $free->id]);

    actingCommercialUser($acme, allCommercialPermissions());

    $this->get(route('admin.customers.create'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($linked, $free, $acme) {
            $values = collect($page->toArray()['props']['customer_options'])->pluck('value');

            expect($values->all())->toContain((string) $free->id)
                ->and($values->all())->not->toContain((string) $linked->id)
                ->and($values->all())->not->toContain((string) $acme->id);
        });
});

it('opciones de proveedor excluyen sesión y ya vinculados donde la sesión compra', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $linked = Company::factory()->create(['status' => CompanyStatus::Active]);
    $free = Company::factory()->create(['status' => CompanyStatus::Active]);
    $closed = Company::factory()->create(['status' => CompanyStatus::Closed]);
    CustomerProvider::factory()->create(['provider_id' => $linked->id, 'customer_id' => $acme->id]);

    actingCommercialUser($acme, allCommercialPermissions());

    $this->get(route('admin.providers.create'))
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($linked, $free, $acme, $closed) {
            $values = collect($page->toArray()['props']['provider_options'])->pluck('value')->all();

            expect($values)->toContain((string) $free->id)
                ->and($values)->not->toContain((string) $linked->id)
                ->and($values)->not->toContain((string) $acme->id)
                ->and($values)->not->toContain((string) $closed->id);
        });
});

// ── 3.1 / 3.2 / 3.3 Providers: menú, permisos, 403 (V-07 / V-08) ───────

it('V-07: seed crea Functionality providers con permisos providers.*', function () {
    $this->seed(AdminCatalogSeeder::class);

    foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
        expect(Permission::query()->where('name', "providers.{$ability}")->exists())->toBeTrue();
    }

    $module = Module::query()->where('slug', 'companies')->firstOrFail();
    $functionality = Functionality::query()->where('slug', 'providers')->firstOrFail();

    expect($functionality->module_id)->toBe($module->id);
});

it('V-08: menú Empresas coloca Proveedores justo tras Patrones de clientes con href /admin/companies/providers', function () {
    $this->seed(AdminCatalogSeeder::class);
    app(RealignMenuCatalog::class)->handle();

    $company = Company::query()->where('slug', 'acme')->first()
        ?? Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = User::factory()->create();
    $user->assignRole(Role::SUPER_ADMIN);
    actingWithCompany($user, $company);

    $menu = app(MenuBuilder::class)->forUser($user);
    $empresas = collect($menu)->firstWhere('slug', 'companies');
    $slugs = collect($empresas['functionalities'])->pluck('slug')->values()->all();
    $item = collect($empresas['functionalities'])->firstWhere('slug', 'providers');

    expect($item)->not->toBeNull()
        ->and($item['href'])->toBe('/admin/companies/providers')
        ->and($item['label'])->toBe(__('proveedores'))
        ->and(array_search('providers', $slugs, true))->toBe(array_search('customer-patterns', $slugs, true) + 1)
        ->and(array_search('customer-patterns', $slugs, true))->toBe(array_search('customers', $slugs, true) + 1)
        ->and(array_search('customers', $slugs, true))->toBe(array_search('worksites', $slugs, true) + 1);
});

it('V-08: usuario con providers.view ve Proveedores en menú; sin permiso no', function () {
    $this->seed(AdminCatalogSeeder::class);

    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingCommercialUser($company, ['providers.view']);

    $menu = app(MenuBuilder::class)->forUser($user);
    $slugs = collect(collect($menu)->firstWhere('slug', 'companies')['functionalities'] ?? [])->pluck('slug')->all();
    expect($slugs)->toContain('providers')->not->toContain('customers');

    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    $noPerm = actingCommercialUser($other, ['customers.view']);
    $menu = app(MenuBuilder::class)->forUser($noPerm);
    $slugs = collect(collect($menu)->firstWhere('slug', 'companies')['functionalities'] ?? [])->pluck('slug')->all();
    expect($slugs)->not->toContain('providers')->toContain('customers');
});

it('V-07: 403 en providers sin permiso y con permisos customers.* solamente', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $row = CustomerProvider::factory()->create([
        'provider_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'customer_id' => $acme->id,
    ]);
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);

    actingCommercialUser($acme, commercialPermissions('customers'));

    $this->get(route('admin.providers.index'))->assertForbidden();
    $this->getJson(route('admin.providers.table'))->assertForbidden();
    $this->get(route('admin.providers.create'))->assertForbidden();
    $this->post(route('admin.providers.store'), ['provider_id' => $counterpart->id])->assertForbidden();
    $this->get(route('admin.providers.edit', $row->id))->assertForbidden();
    $this->delete(route('admin.providers.destroy', $row->id))->assertForbidden();

    expect(CustomerProvider::query()->withoutGlobalScope('company')->whereKey($row->id)->exists())->toBeTrue();
});

it('providers.view permite Index y la UI Inertia; sin providers.update no hay Edit', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $row = CustomerProvider::factory()->create([
        'provider_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'customer_id' => $acme->id,
    ]);

    actingCommercialUser($acme, ['providers.view']);

    $this->get(route('admin.providers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Providers/Index'));
    $this->get(route('admin.providers.edit', $row->id))->assertForbidden();
});

it('Providers Create y Edit reutilizan el form XOR y el shell General', function () {
    $form = (string) file_get_contents(resource_path('js/Pages/Admin/Customers/components/CommercialLinkCreateForm.tsx'));
    $create = (string) file_get_contents(resource_path('js/Pages/Admin/Providers/Create.tsx'));
    $edit = (string) file_get_contents(resource_path('js/Pages/Admin/Providers/Edit.tsx'));

    expect($create)->toContain('CommercialLinkCreateForm')
        ->and($create)->toContain('role="provider"')
        ->and($create)->toContain('/admin/companies/providers')
        ->and($form)->toContain('also_customer')
        ->and($form)->toContain('provider_id')
        ->and($edit)->toContain('RecordEditLayout')
        ->and($edit)->toContain("id: 'general'")
        ->and($edit)->toContain('/admin/companies/providers');
});
