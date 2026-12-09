<?php

use App\Domains\Admin\Actions\CreateCustomerProvider;
use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Services\MenuBuilder;
use App\Models\User;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
 * @param  list<string>  $extra
 */
function actingCustomerUser(Company $company, array $extra = []): User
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
    $names = array_merge(
        [
            'companies.access',
            'customers.view',
            'customers.viewAny',
            'customers.create',
            'customers.update',
            'customers.delete',
        ],
        $extra,
    );
    $user->givePermissionTo(
        collect($names)->map(fn (string $name) => Permission::findOrCreate($name))->all(),
    );
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    return $user;
}

it('factory crea CustomerProvider con modo none y columnas provider/customer', function () {
    $row = CustomerProvider::factory()->create();

    expect($row->pricing_mode)->toBe(CustomerPricingMode::None)
        ->and($row->discount_rates)->toBe([])
        ->and($row->margin_rate)->toBeNull()
        ->and($row->provider_id)->toBeInt()
        ->and($row->customer_id)->toBeInt()
        ->and($row->provider)->toBeInstanceOf(Company::class)
        ->and($row->customer)->toBeInstanceOf(Company::class);
});

it('aísla CustomerProvider entre providers (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);

    $own = CustomerProvider::factory()->create([
        'provider_id' => $companyA->id,
        'customer_id' => $customer->id,
    ]);
    $foreign = CustomerProvider::factory()->create([
        'provider_id' => $companyB->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
    ]);

    actingCustomerUser($companyA);

    $this->get(route('admin.customers.edit', $foreign))->assertNotFound();

    $this->put(route('admin.customers.update', $foreign), [
        'pricing_mode' => CustomerPricingMode::Margin->value,
        'margin_rate' => '10',
    ])->assertNotFound();

    expect(CustomerProvider::query()->whereKey($own->id)->exists())->toBeTrue()
        ->and(CustomerProvider::query()->whereKey($foreign->id)->exists())->toBeFalse()
        ->and(CustomerProvider::query()->withoutGlobalScopes()->whereKey($foreign->id)->exists())->toBeTrue();
});

it('vínculo bilateral ACME↔TRUFAX solo ve la fila donde es provider', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'ACME']);
    $trufax = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'TRUFAX']);

    $acmeAsProvider = CustomerProvider::factory()->create([
        'provider_id' => $acme->id,
        'customer_id' => $trufax->id,
    ]);
    $trufaxAsProvider = CustomerProvider::factory()->create([
        'provider_id' => $trufax->id,
        'customer_id' => $acme->id,
    ]);

    actingCustomerUser($acme);
    $this->get(route('admin.customers.edit', $acmeAsProvider))->assertOk();
    $this->get(route('admin.customers.edit', $trufaxAsProvider))->assertNotFound();
    expect(CustomerProvider::query()->pluck('id')->all())->toBe([$acmeAsProvider->id]);

    actingCustomerUser($trufax);
    $this->get(route('admin.customers.edit', $trufaxAsProvider))->assertOk();
    $this->get(route('admin.customers.edit', $acmeAsProvider))->assertNotFound();
    expect(CustomerProvider::query()->pluck('id')->all())->toBe([$trufaxAsProvider->id]);
});

it('crea cliente none (b2b) y modos discount/margin con clean al cambiar', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingCustomerUser($company);
    $customer = Company::factory()->create(['status' => CompanyStatus::Active, 'name' => 'Cliente Alpha']);

    $this->post(route('admin.customers.store'), [
        'customer_id' => $customer->id,
        // Create ya no admite pricing: se ignora y la fila nace en none.
        'pricing_mode' => CustomerPricingMode::Margin->value,
        'margin_rate' => '50',
    ])->assertRedirect();

    $row = CustomerProvider::query()->where('customer_id', $customer->id)->firstOrFail();
    expect($row->pricing_mode)->toBe(CustomerPricingMode::None)
        ->and($row->margin_rate)->toBeNull()
        ->and($row->b2b)->toBeTrue()
        ->and($row->b2c)->toBeFalse()
        ->and($row->provider_id)->toBe($company->id)
        ->and($row->created_by)->toBe($user->id);

    $this->put(route('admin.customers.update', $row), [
        'pricing_mode' => CustomerPricingMode::Discount->value,
        'discount_rates' => [10, 5, 2],
    ])->assertRedirect();

    $row->refresh();
    expect($row->pricing_mode)->toBe(CustomerPricingMode::Discount)
        ->and($row->discount_rates)->toBe(['10.0000', '5.0000', '2.0000'])
        ->and($row->margin_rate)->toBeNull()
        ->and($row->updated_by)->toBe($user->id);

    $this->put(route('admin.customers.update', $row), [
        'pricing_mode' => CustomerPricingMode::Margin->value,
        'margin_rate' => '25',
        'discount_rates' => [99],
    ])->assertRedirect();

    $row->refresh();
    expect($row->pricing_mode)->toBe(CustomerPricingMode::Margin)
        ->and((string) $row->margin_rate)->toBe('25.0000')
        ->and($row->discount_rates)->toBe([]);

    $this->put(route('admin.customers.update', $row), [
        'pricing_mode' => CustomerPricingMode::None->value,
        'discount_rates' => [1],
        'margin_rate' => '50',
    ])->assertRedirect();

    $row->refresh();
    expect($row->pricing_mode)->toBe(CustomerPricingMode::None)
        ->and($row->discount_rates)->toBe([])
        ->and($row->margin_rate)->toBeNull();
});

it('update rechaza lista vacía en discount y margen ausente (backend; sin UI en Edit)', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerUser($company);
    $row = CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
    ]);

    $this->from(route('admin.customers.edit', $row))
        ->put(route('admin.customers.update', $row), [
            'pricing_mode' => CustomerPricingMode::Discount->value,
            'discount_rates' => [],
        ])
        ->assertSessionHasErrors('discount_rates');

    $this->from(route('admin.customers.edit', $row))
        ->put(route('admin.customers.update', $row), [
            'pricing_mode' => CustomerPricingMode::Margin->value,
        ])
        ->assertSessionHasErrors('margin_rate');
});

it('rechaza self, duplicado y selección sin empresa en Create cliente', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerUser($company);
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);

    $this->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), ['customer_id' => $company->id])
        ->assertSessionHasErrors('customer_id');

    $this->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), [])
        ->assertSessionHasErrors(['name', 'nif']);

    app(CreateCustomerProvider::class)->handle([
        'counterpart_id' => $customer->id,
    ]);

    $this->from(route('admin.customers.create'))
        ->post(route('admin.customers.store'), ['customer_id' => $customer->id])
        ->assertSessionHasErrors('customer_id');
});

it('403 sin update y permisos customers.* tras seed', function () {
    $this->seed(AdminCatalogSeeder::class);

    foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
        expect(Permission::query()->where('name', "customers.{$ability}")->exists())->toBeTrue();
    }

    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);
    $row = CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    actingCustomerUser($company, [
        // override: only view
    ]);

    // Rebuild user with only view
    $viewer = User::factory()->create(['status' => true]);
    actingWithCompany($viewer, $company);
    setPermissionsTeamId($company->id);
    $viewer->givePermissionTo(
        collect(['companies.access', 'customers.view', 'customers.viewAny'])
            ->map(fn (string $name) => Permission::findOrCreate($name))
            ->all(),
    );

    $this->put(route('admin.customers.update', $row), [
        'pricing_mode' => CustomerPricingMode::Margin->value,
        'margin_rate' => '10',
    ])->assertForbidden();
});

it('menú Empresas incluye Clientes con href', function () {
    $this->seed(AdminCatalogSeeder::class);
    app(RealignMenuCatalog::class)->handle();

    $company = Company::query()->where('slug', 'acme')->first()
        ?? Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = User::factory()->create();
    $user->assignRole(Role::SUPER_ADMIN);
    actingWithCompany($user, $company);

    $menu = app(MenuBuilder::class)->forUser($user);
    $empresas = collect($menu)->firstWhere('slug', 'companies')
        ?? collect($menu)->firstWhere('slug', 'empresas');
    $item = collect($empresas['functionalities'] ?? [])->firstWhere('slug', 'customers');

    expect($item)->not->toBeNull()
        ->and($item['href'])->toBe(route('admin.customers.index', absolute: false))
        ->and($item['label'])->toBe(__('clientes'));
});

it('table JSON popula customer_name vía join', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerUser($company);
    $customer = Company::factory()->create([
        'status' => CompanyStatus::Active,
        'name' => 'Cliente Tabla Join',
    ]);
    CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $this->getJson(route('admin.customers.table'))
        ->assertOk()
        ->assertJsonFragment(['customer_name' => 'Cliente Tabla Join']);
});

it('Index/Create/Edit exponen UI (Edit shell solo General) y source XOR sin pricing', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerUser($company);
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);
    $row = CustomerProvider::factory()->discount([10, 5])->create([
        'provider_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $this->get(route('admin.customers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Customers/Index'));

    $other = Company::factory()->create(['status' => CompanyStatus::Active]);

    $response = $this->get(route('admin.customers.create'))->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Customers/Create')
        ->has('customer_options'));

    /** @var list<array{value?: string}> $options */
    $options = $response->original->getData()['page']['props']['customer_options'];
    $values = collect($options)->pluck('value')->map(fn ($v) => (string) $v);

    expect($values)->toContain((string) $other->id)
        ->and($values)->not->toContain((string) $company->id);

    expect((string) file_get_contents(resource_path('js/Pages/Admin/Customers/components/CommercialLinkCreateForm.tsx')))
        ->toContain('vinculo_create_intro_cliente')
        ->toContain('vinculo_create_intro_proveedor')
        ->toContain('commercial-link-intro');

    $this->get(route('admin.customers.edit', $row))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Customers/Edit')
            ->where('customer.customer_id', $customer->id)
            ->where('customer.customer_name', $customer->name)
            ->where('customer.customer_nif', $customer->nif)
            ->where('customer.b2b', true)
            ->where('customer.b2c', false)
            ->where('can.delete', true));

    $form = (string) file_get_contents(resource_path('js/Pages/Admin/Customers/components/CommercialLinkCreateForm.tsx'));
    $edit = (string) file_get_contents(resource_path('js/Pages/Admin/Customers/Edit.tsx'));

    expect($form)->toContain('md:grid-cols-[1fr_auto_1fr]')
        ->and($form)->toContain('vinculo_tambien_proveedor')
        ->and($form)->toContain('vinculo_tambien_cliente')
        ->and($form)->toContain('customer_id')
        ->and($form)->not->toContain('RadioGroup')
        ->and($form)->not->toContain('cliente_modalidad_precio')
        ->and($edit)->toContain('RecordEditLayout')
        ->and($edit)->toContain("id: 'general'")
        ->and($edit)->not->toContain("id: 'pricing'");
});
