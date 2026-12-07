<?php

use App\Domains\Admin\Actions\CreateWorksite;
use App\Domains\Admin\Actions\RealignMenuCatalog;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\ResolveEffectiveCustomerPricing;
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
function actingWorksiteUser(Company $company, array $extra = []): User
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
            'worksites.view',
            'worksites.viewAny',
            'worksites.create',
            'worksites.update',
            'worksites.delete',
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

function makeCustomerProvider(Company $provider, ?CustomerPricingMode $mode = null): CustomerProvider
{
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);

    return CustomerProvider::factory()
        ->state(match ($mode) {
            CustomerPricingMode::Discount => [
                'pricing_mode' => CustomerPricingMode::Discount,
                'discount_rates' => ['10.0000', '5.0000'],
                'margin_rate' => null,
            ],
            CustomerPricingMode::Margin => [
                'pricing_mode' => CustomerPricingMode::Margin,
                'discount_rates' => [],
                'margin_rate' => '20.0000',
            ],
            default => [
                'pricing_mode' => CustomerPricingMode::None,
                'discount_rates' => [],
                'margin_rate' => null,
            ],
        })
        ->create([
            'provider_id' => $provider->id,
            'customer_id' => $customer->id,
        ]);
}

it('factory crea Worksite unset con provider_id del CP', function () {
    $cp = CustomerProvider::factory()->create();
    $row = Worksite::factory()->create([
        'customer_provider_id' => $cp->id,
        'provider_id' => $cp->provider_id,
    ]);

    expect($row->status)->toBe(WorksiteStatus::Active)
        ->and($row->provider_id)->toBe($cp->provider_id)
        ->and($row->discount_rates)->toBeNull()
        ->and($row->margin_rate)->toBeNull();
});

it('aísla Worksite entre providers (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $cpA = makeCustomerProvider($companyA, CustomerPricingMode::Discount);
    $cpB = makeCustomerProvider($companyB, CustomerPricingMode::Discount);

    $own = Worksite::factory()->create([
        'customer_provider_id' => $cpA->id,
        'provider_id' => $companyA->id,
    ]);
    $foreign = Worksite::factory()->create([
        'customer_provider_id' => $cpB->id,
        'provider_id' => $companyB->id,
    ]);

    actingWorksiteUser($companyA);

    $this->get(route('admin.customers.worksites.edit', [$cpA, $foreign]))->assertNotFound();
    $this->get(route('admin.customers.worksites.edit', [$cpB, $foreign]))->assertNotFound();

    expect(Worksite::query()->whereKey($own->id)->exists())->toBeTrue()
        ->and(Worksite::query()->whereKey($foreign->id)->exists())->toBeFalse()
        ->and(Worksite::query()->withoutGlobalScopes()->whereKey($foreign->id)->exists())->toBeTrue();
});

it('ResolveEffectiveCustomerPricing hereda, sustituye y PVP', function () {
    $resolver = app(ResolveEffectiveCustomerPricing::class);
    $provider = Company::factory()->create(['status' => CompanyStatus::Active]);

    $cpNone = makeCustomerProvider($provider, CustomerPricingMode::None);
    $wsNone = Worksite::factory()->create([
        'customer_provider_id' => $cpNone->id,
        'provider_id' => $provider->id,
    ]);
    expect($resolver->handle($cpNone, $wsNone)['is_pvp'])->toBeTrue()
        ->and($resolver->handle($cpNone, $wsNone)['source'])->toBe('pvp');

    $cpDisc = makeCustomerProvider($provider, CustomerPricingMode::Discount);
    $wsUnset = Worksite::factory()->create([
        'customer_provider_id' => $cpDisc->id,
        'provider_id' => $provider->id,
    ]);
    $inherited = $resolver->handle($cpDisc, $wsUnset);
    expect($inherited['source'])->toBe('customer')
        ->and($inherited['discount_rates'])->toBe(['10.0000', '5.0000']);

    $wsOverride = Worksite::factory()->withDiscountOverride([15, 3])->create([
        'customer_provider_id' => $cpDisc->id,
        'provider_id' => $provider->id,
    ]);
    $replaced = $resolver->handle($cpDisc, $wsOverride);
    expect($replaced['source'])->toBe('worksite')
        ->and($replaced['discount_rates'])->toBe(['15', '3']);

    $cpMargin = makeCustomerProvider($provider, CustomerPricingMode::Margin);
    $wsMarginUnset = Worksite::factory()->create([
        'customer_provider_id' => $cpMargin->id,
        'provider_id' => $provider->id,
    ]);
    expect($resolver->handle($cpMargin, $wsMarginUnset)['margin_rate'])->toBe('20.0000')
        ->and($resolver->handle($cpMargin, $wsMarginUnset)['source'])->toBe('customer');

    $wsMarginOverride = Worksite::factory()->withMarginOverride('12.5000')->create([
        'customer_provider_id' => $cpMargin->id,
        'provider_id' => $provider->id,
    ]);
    expect($resolver->handle($cpMargin, $wsMarginOverride)['margin_rate'])->toBe('12.5000')
        ->and($resolver->handle($cpMargin, $wsMarginOverride)['source'])->toBe('worksite');
});

it('crea y actualiza obra con override y Auditable', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingWorksiteUser($company);
    $cp = makeCustomerProvider($company, CustomerPricingMode::Discount);

    $this->post(route('admin.customers.worksites.store', $cp), [
        'name' => 'Obra Alpha',
        'status' => WorksiteStatus::Active->value,
        'discount_rates' => [12, 4],
    ])->assertRedirect();

    $row = Worksite::query()->where('name', 'Obra Alpha')->firstOrFail();
    expect($row->provider_id)->toBe($company->id)
        ->and($row->customer_provider_id)->toBe($cp->id)
        ->and($row->discount_rates)->toBe(['12.0000', '4.0000'])
        ->and($row->created_by)->toBe($user->id);

    $this->put(route('admin.customers.worksites.update', [$cp, $row]), [
        'name' => 'Obra Alpha',
        'status' => WorksiteStatus::Active->value,
        'discount_rates' => [],
    ])->assertRedirect();

    $row->refresh();
    expect($row->discount_rates)->toBeNull()
        ->and($row->updated_by)->toBe($user->id);
});

it('cambio de modalidad del cliente resetea overrides de obras', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingWorksiteUser($company);
    $cp = makeCustomerProvider($company, CustomerPricingMode::Discount);
    $ws = Worksite::factory()->withDiscountOverride([9, 1])->create([
        'customer_provider_id' => $cp->id,
        'provider_id' => $company->id,
        'updated_by' => null,
    ]);
    $previousUpdatedAt = $ws->updated_at?->toIso8601String();

    $this->travel(2)->seconds();

    $this->put(route('admin.customers.update', $cp), [
        'pricing_mode' => CustomerPricingMode::Margin->value,
        'margin_rate' => '25',
    ])->assertRedirect();

    $ws->refresh();
    expect($ws->discount_rates)->toBeNull()
        ->and($ws->margin_rate)->toBeNull()
        ->and($ws->updated_by)->toBe($user->id)
        ->and($ws->updated_at?->toIso8601String())->not->toBe($previousUpdatedAt);

    $ws->forceFill(['margin_rate' => '11.0000'])->save();

    $this->put(route('admin.customers.update', $cp), [
        'pricing_mode' => CustomerPricingMode::None->value,
    ])->assertRedirect();

    $ws->refresh();
    expect($ws->discount_rates)->toBeNull()
        ->and($ws->margin_rate)->toBeNull()
        ->and($ws->updated_by)->toBe($user->id);
});

it('403 sin worksites.update y permisos tras seed', function () {
    $this->seed(AdminCatalogSeeder::class);
    app(RealignMenuCatalog::class)->handle();

    foreach (['view', 'viewAny', 'create', 'update', 'delete'] as $ability) {
        expect(Permission::query()->where('name', "worksites.{$ability}")->exists())->toBeTrue();
    }

    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    enableModuleForCompany($company, 'companies');
    $cp = makeCustomerProvider($company, CustomerPricingMode::None);
    $ws = Worksite::factory()->create([
        'customer_provider_id' => $cp->id,
        'provider_id' => $company->id,
    ]);

    $viewer = User::factory()->create(['status' => true]);
    actingWithCompany($viewer, $company);
    setPermissionsTeamId($company->id);
    $viewer->givePermissionTo(
        collect([
            'companies.access',
            'customers.view',
            'customers.viewAny',
            'customers.update',
            'worksites.view',
            'worksites.viewAny',
        ])->map(fn (string $name) => Permission::findOrCreate($name))->all(),
    );

    $this->put(route('admin.customers.worksites.update', [$cp, $ws]), [
        'name' => 'X',
        'status' => WorksiteStatus::Active->value,
    ])->assertForbidden();
});

it('Index/Create/Edit obras y CTA en Edit cliente', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteUser($company);
    $cp = makeCustomerProvider($company, CustomerPricingMode::Margin);
    $ws = Worksite::factory()->withMarginOverride('8.0000')->create([
        'customer_provider_id' => $cp->id,
        'provider_id' => $company->id,
        'name' => 'CC Beta',
    ]);

    $this->get(route('admin.customers.edit', $cp))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Customers/Edit'));

    $this->get(route('admin.customers.worksites.index', $cp))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Customers/Worksites/Index'));

    $this->get(route('admin.customers.worksites.create', $cp))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Customers/Worksites/Create')
            ->where('customer.pricing_mode', 'margin'));

    $this->get(route('admin.customers.worksites.edit', [$cp, $ws]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Customers/Worksites/Edit')
            ->where('worksite.name', 'CC Beta')
            ->where('worksite.margin_rate', '8.0000'));

    $form = (string) file_get_contents(resource_path('js/Pages/Admin/Customers/Worksites/components/WorksiteForm.tsx'));
    $editCustomer = (string) file_get_contents(resource_path('js/Pages/Admin/Customers/Edit.tsx'));
    expect($form)->toContain('NumberInput')
        ->and($form)->toContain('obra_limpiar_override')
        ->and($form)->not->toContain('Descuento')
        ->and($editCustomer)->toContain('gestionar_obras')
        ->and($editCustomer)->toContain('/worksites');
});

it('CreateWorksite copia provider_id del cliente comercial', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteUser($company);
    $cp = makeCustomerProvider($company, CustomerPricingMode::None);

    $row = app(CreateWorksite::class)->handle($cp, [
        'name' => 'Obra Action',
        'status' => WorksiteStatus::Active,
    ]);

    expect($row->provider_id)->toBe($cp->provider_id)
        ->and($row->customer_provider_id)->toBe($cp->id);
});
