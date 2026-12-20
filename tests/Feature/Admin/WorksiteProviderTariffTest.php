<?php

use App\Domains\Admin\Actions\AssignCustomerProviderTariff;
use App\Domains\Admin\Actions\AssignWorksiteProviderTariff;
use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Actions\DetachWorksiteProviderTariff;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\StartingSalePriceOrigin;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;
use App\Domains\Admin\Support\ResolveEffectiveCustomerPricing;
use App\Domains\Admin\Support\ResolveStartingSalePrice;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

/**
 * @param  list<string>|null  $permissions
 */
function actingWorksiteTariffUser(Company $company, ?array $permissions = null): User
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
    $names = $permissions ?? [
        'companies.access',
        'worksites.view',
        'worksites.viewAny',
        'worksites.create',
        'worksites.update',
        'worksites.delete',
    ];
    $user->givePermissionTo(
        collect($names)->map(fn (string $name) => Permission::findOrCreate($name))->all(),
    );
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    return $user;
}

function makeWorksiteForProvider(Company $provider): Worksite
{
    return Worksite::factory()->create([
        'company_id' => $provider->id,
        'status' => WorksiteStatus::Active,
    ]);
}

function actingWorksiteTariffLinkUser(Company $company): User
{
    return actingWorksiteTariffUser($company, [
        'companies.access',
        'customers.update',
        'worksites.view',
        'worksites.update',
    ]);
}

function makeTutoredWorksiteForTariffProvider(Company $provider): Worksite
{
    $tutored = app(CreateTutoredCompany::class)->handle(
        [
            'name' => 'Tutelada pool tarifas '.fake()->unique()->numerify('####'),
            'nif' => 'B'.fake()->unique()->numerify('########'),
        ],
        $provider,
    );
    CustomerProvider::factory()->create([
        'provider_id' => $provider->id,
        'customer_id' => $tutored->id,
    ]);

    return Worksite::factory()->create([
        'company_id' => $tutored->id,
        'status' => WorksiteStatus::Active,
    ]);
}

it('expone rutas admin.worksites.tariffs.*', function () {
    expect(Route::has('admin.worksites.tariffs.index'))->toBeTrue()
        ->and(Route::has('admin.worksites.tariffs.store'))->toBeTrue()
        ->and(Route::has('admin.worksites.tariffs.update'))->toBeTrue()
        ->and(Route::has('admin.worksites.tariffs.destroy'))->toBeTrue();
});

it('asigna primera tarifa como default sin sync pricing_mode del CP', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffLinkUser($company);
    $worksite = makeTutoredWorksiteForTariffProvider($company);
    $cp = CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'pricing_mode' => CustomerPricingMode::None,
    ]);
    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '15',
        'status' => TariffStatus::Active,
    ]);

    $this->post(route('admin.worksites.tariffs.store', $worksite), [
        'tariff_id' => $tariff->id,
    ])->assertRedirect();

    $assignment = WorksiteProviderTariff::query()
        ->where('worksite_id', $worksite->id)
        ->where('provider_id', $company->id)
        ->firstOrFail();

    expect($assignment->is_default)->toBeTrue()
        ->and($assignment->tariff_id)->toBe($tariff->id)
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::None);
});

it('segunda tarifa mantiene un solo default; duplicado rechazado', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffLinkUser($company);
    $worksite = makeTutoredWorksiteForTariffProvider($company);
    $tariffA = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);
    $tariffB = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);

    app(AssignWorksiteProviderTariff::class)->handle($worksite, $tariffA->id);
    app(AssignWorksiteProviderTariff::class)->handle($worksite, $tariffB->id);

    expect(WorksiteProviderTariff::query()->where('worksite_id', $worksite->id)->count())->toBe(2)
        ->and(WorksiteProviderTariff::query()->where('worksite_id', $worksite->id)->where('is_default', true)->count())->toBe(1);

    $this->from(route('admin.customers.index'))
        ->post(route('admin.worksites.tariffs.store', $worksite), ['tariff_id' => $tariffA->id])
        ->assertRedirect()
        ->assertSessionHasErrors('tariff_id');
});

it('marca default y detach promueve otra del mismo par', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffLinkUser($company);
    $worksite = makeTutoredWorksiteForTariffProvider($company);
    $tariffA = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);
    $tariffB = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);

    $first = app(AssignWorksiteProviderTariff::class)->handle($worksite, $tariffA->id);
    $second = app(AssignWorksiteProviderTariff::class)->handle($worksite, $tariffB->id);

    $this->put(route('admin.worksites.tariffs.update', [$worksite, $second]), [
        'is_default' => true,
    ])->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();

    $this->delete(route('admin.worksites.tariffs.destroy', [$worksite, $second]))->assertRedirect();

    expect($first->fresh()->is_default)->toBeTrue();

    app(DetachWorksiteProviderTariff::class)->handle($worksite, $first->fresh());

    expect(WorksiteProviderTariff::query()->where('worksite_id', $worksite->id)->count())->toBe(0);
});

it('rechaza tarifa de otra company o Inactive', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffLinkUser($company);
    $worksite = makeTutoredWorksiteForTariffProvider($company);

    $foreign = Tariff::factory()->create(['company_id' => $other->id, 'status' => TariffStatus::Active]);
    $inactive = Tariff::factory()->inactive()->create(['company_id' => $company->id]);

    $this->from(route('admin.customers.index'))
        ->post(route('admin.worksites.tariffs.store', $worksite), ['tariff_id' => $foreign->id])
        ->assertSessionHasErrors('tariff_id');

    $this->from(route('admin.customers.index'))
        ->post(route('admin.worksites.tariffs.store', $worksite), ['tariff_id' => $inactive->id])
        ->assertSessionHasErrors('tariff_id');
});

it('aísla mutaciones del pool entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $worksiteB = makeWorksiteForProvider($companyB);
    $tariffB = Tariff::factory()->create(['company_id' => $companyB->id, 'status' => TariffStatus::Active]);
    $assignmentB = WorksiteProviderTariff::factory()->default()->create([
        'worksite_id' => $worksiteB->id,
        'provider_id' => $companyB->id,
        'tariff_id' => $tariffB->id,
    ]);

    actingWorksiteTariffUser($companyA);

    // Store: CC ajeno → 403 (authz). Update/destroy: assignment de otro provider → 404 (scope).
    $this->post(route('admin.worksites.tariffs.store', $worksiteB), [
        'tariff_id' => $tariffB->id,
    ])->assertForbidden();

    $this->put(route('admin.worksites.tariffs.update', [$worksiteB, $assignmentB]), [
        'is_default' => true,
    ])->assertNotFound();

    $this->delete(route('admin.worksites.tariffs.destroy', [$worksiteB, $assignmentB]))
        ->assertNotFound();

    expect(WorksiteProviderTariff::query()->withoutGlobalScopes()->whereKey($assignmentB->id)->exists())->toBeTrue();
});

it('cascada resolve CC → CP → PVP y StartingSalePrice usa worksite', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffUser($company);

    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);
    $cp = CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => $customer->id,
        'pricing_mode' => CustomerPricingMode::None,
    ]);
    $worksite = makeWorksiteForProvider($company);

    $cpTariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '10.0000',
        'status' => TariffStatus::Active,
    ]);
    $wsTariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '20.0000',
        'status' => TariffStatus::Active,
    ]);

    app(AssignCustomerProviderTariff::class)->handle($cp, $cpTariff->id);
    $cp->refresh();
    expect($cp->pricing_mode)->toBe(CustomerPricingMode::Discount);

    $withoutWs = app(ResolveEffectiveCustomerPricing::class)->handle($cp, $worksite);
    expect($withoutWs['source'])->toBe('customer')
        ->and($withoutWs['discount_rates'])->toBe(['10.0000'])
        ->and($withoutWs['tariff_id'])->toBe($cpTariff->id)
        ->and($withoutWs['profit_margin_id'])->toBeNull();

    app(AssignWorksiteProviderTariff::class)->handle($worksite, $wsTariff->id);

    $withWs = app(ResolveEffectiveCustomerPricing::class)->handle($cp, $worksite);
    expect($withWs['source'])->toBe('worksite')
        ->and($withWs['discount_rates'])->toBe(['20.0000'])
        ->and($withWs['tariff_id'])->toBe($wsTariff->id)
        ->and($withWs['profit_margin_id'])->toBeNull();

    $product = Product::factory()->create(['company_id' => $company->id]);
    ProductPrice::factory()->forProduct($product)->current()->create([
        'base_sale_price' => '100.000',
    ]);
    $product = $product->fresh(['currentPrice']);

    $sale = app(ResolveStartingSalePrice::class)->handle($product, $cp, $worksite);

    expect($sale['resolved_price'])->toBe('80.000')
        ->and($sale['origin'])->toBe(StartingSalePriceOrigin::SheetDiscount)
        ->and($sale['breakdown']['sheet_source'])->toBe('worksite')
        ->and($sale['breakdown']['discount_rates'])->toBe(['20.0000']);
});

it('Edit Worksite maestro sin props ni UI de pool; modal cliente intacto', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffUser($company);
    $worksite = makeWorksiteForProvider($company);
    Tariff::factory()->create([
        'company_id' => $company->id,
        'name' => 'Obra especial',
        'discount_rate' => '8.5',
        'status' => TariffStatus::Active,
    ]);

    $this->get(route('admin.worksites.edit', $worksite))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Worksites/Edit')
            ->missing('assigned_tariffs')
            ->missing('tariff_options')
            ->missing('can.manage_tariffs'));

    $providersEdit = File::get(resource_path('js/Pages/Admin/Providers/Edit.tsx'));
    $customersEdit = File::get(resource_path('js/Pages/Admin/Customers/Edit.tsx'));
    $customerTariffsPanel = File::get(resource_path('js/Pages/Admin/Customers/components/CustomerTariffsPanel.tsx'));
    $worksiteTariffsDialog = File::get(resource_path('js/Pages/Admin/Worksites/components/WorksiteTariffsDialog.tsx'));
    $worksitesTab = File::get(resource_path('js/Pages/Admin/Customers/components/CommercialLinkWorksitesTab.tsx'));
    $worksitesEdit = File::get(resource_path('js/Pages/Admin/Worksites/Edit.tsx'));
    $tariffPoolHook = File::get(resource_path('js/Pages/Admin/Worksites/hooks/useWorksiteTariffPool.ts'));

    expect($providersEdit)->not->toContain('pricingMode')
        ->and($customersEdit)->toContain('pricingMode={customer.pricing_mode}')
        ->and($customerTariffsPanel)->toContain('ConfirmDialog')
        ->and($customerTariffsPanel)->toContain('Star')
        ->and($customerTariffsPanel)->toContain('Trash2')
        ->and($customerTariffsPanel)->not->toContain(">{t('quitar')}")
        ->and($customerTariffsPanel)->not->toContain(">{t('marcar_por_defecto')}")
        ->and($worksiteTariffsDialog)->toContain('ConfirmDialog')
        ->and($worksiteTariffsDialog)->toContain('marcar_por_defecto')
        ->and($worksiteTariffsDialog)->toContain('<table')
        ->and($worksitesTab)->toContain('WorksiteTariffsDialog')
        ->and($worksitesTab)->toContain('pricingMode')
        ->and($worksitesTab)->not->toContain('WorksiteTariffsPanel')
        ->and($worksitesEdit)->not->toContain('WorksiteTariffsPanel')
        ->and($worksitesEdit)->not->toContain('assigned_tariffs')
        ->and($worksitesEdit)->not->toContain("id: 'tariffs'")
        ->and(File::exists(resource_path('js/Pages/Admin/Worksites/components/WorksiteTariffsPanel.tsx')))->toBeFalse()
        ->and($worksiteTariffsDialog)->toContain('useWorksiteTariffPool')
        ->and($tariffPoolHook)->toContain('getJson');
});

it('403 sin worksites.update al mutar pool', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffUser($company, ['companies.access', 'customers.update', 'worksites.view']);
    $worksite = makeTutoredWorksiteForTariffProvider($company);
    $tariff = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);

    $this->post(route('admin.worksites.tariffs.store', $worksite), [
        'tariff_id' => $tariff->id,
    ])->assertForbidden();
});

it('403 dueño sobre CC propio al mutar o listar pool de tarifas', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteTariffUser($company);
    $worksite = makeWorksiteForProvider($company);
    $tariff = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);
    $assignment = WorksiteProviderTariff::factory()->default()->create([
        'worksite_id' => $worksite->id,
        'provider_id' => $company->id,
        'tariff_id' => $tariff->id,
    ]);

    $this->getJson(route('admin.worksites.tariffs.index', $worksite))->assertForbidden();
    $this->post(route('admin.worksites.tariffs.store', $worksite), [
        'tariff_id' => $tariff->id,
    ])->assertForbidden();
    $this->put(route('admin.worksites.tariffs.update', [$worksite, $assignment]), [
        'is_default' => true,
    ])->assertForbidden();
    $this->delete(route('admin.worksites.tariffs.destroy', [$worksite, $assignment]))->assertForbidden();

    expect(WorksiteProviderTariff::query()->whereKey($assignment->id)->exists())->toBeTrue();
});

it('tutor muta pool sobre CC de tutelada vía commercial-link (sin Policy update del CC)', function () {
    $provider = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada Tarifas CC', 'nif' => 'B81111111'],
        $provider,
    );
    CustomerProvider::factory()->create([
        'provider_id' => $provider->id,
        'customer_id' => $tutored->id,
    ]);
    $worksite = Worksite::factory()->create([
        'company_id' => $tutored->id,
        'status' => WorksiteStatus::Active,
    ]);
    $tariffA = Tariff::factory()->create([
        'company_id' => $provider->id,
        'discount_rate' => '12.0000',
        'status' => TariffStatus::Active,
    ]);
    $tariffB = Tariff::factory()->create([
        'company_id' => $provider->id,
        'discount_rate' => '18.0000',
        'status' => TariffStatus::Active,
    ]);

    // Spatie worksites.update habilita allowsManageWorksites; Policy update del CC ajeno no aplica.
    actingWorksiteTariffUser($provider, [
        'companies.access',
        'customers.update',
        'worksites.view',
        'worksites.update',
    ]);

    $this->post(route('admin.worksites.tariffs.store', $worksite->id), [
        'tariff_id' => $tariffA->id,
    ])->assertRedirect();

    $first = WorksiteProviderTariff::query()
        ->withoutGlobalScopes()
        ->where('worksite_id', $worksite->id)
        ->where('provider_id', $provider->id)
        ->where('tariff_id', $tariffA->id)
        ->firstOrFail();

    expect($first->is_default)->toBeTrue()
        ->and((int) $first->worksite_id)->toBe($worksite->id)
        ->and((int) $first->provider_id)->toBe($provider->id);

    app(AssignWorksiteProviderTariff::class)->handle(
        Worksite::query()->withoutGlobalScope('company')->findOrFail($worksite->id),
        $tariffB->id,
    );
    $second = WorksiteProviderTariff::query()
        ->where('worksite_id', $worksite->id)
        ->where('tariff_id', $tariffB->id)
        ->firstOrFail();

    $this->put(route('admin.worksites.tariffs.update', [$worksite->id, $second]), [
        'is_default' => true,
    ])->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();

    $this->getJson(route('admin.worksites.tariffs.index', $worksite->id))
        ->assertOk()
        ->assertJsonCount(2, 'assigned_tariffs');
});

it('no-tutor no muta pool sobre CC de tutelada ajena', function () {
    $provider = Company::factory()->create(['status' => CompanyStatus::Active]);
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada Ajena Tarifas', 'nif' => 'B82222222'],
        $otherTutor,
    );
    CustomerProvider::factory()->create([
        'provider_id' => $provider->id,
        'customer_id' => $tutored->id,
    ]);
    $worksite = Worksite::factory()->create([
        'company_id' => $tutored->id,
        'status' => WorksiteStatus::Active,
    ]);
    $tariff = Tariff::factory()->create([
        'company_id' => $provider->id,
        'status' => TariffStatus::Active,
    ]);

    actingWorksiteTariffUser($provider, [
        'companies.access',
        'customers.update',
        'worksites.view',
        'worksites.update',
    ]);

    $this->post(route('admin.worksites.tariffs.store', $worksite->id), [
        'tariff_id' => $tariff->id,
    ])->assertForbidden();
});

it('dos providers mantienen pools y defaults independientes sobre el mismo worksite', function () {
    $providerA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $providerB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $worksite = Worksite::factory()->create([
        'company_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'status' => WorksiteStatus::Active,
    ]);
    $tariffA = Tariff::factory()->create([
        'company_id' => $providerA->id,
        'discount_rate' => '10.0000',
        'status' => TariffStatus::Active,
    ]);
    $tariffB = Tariff::factory()->create([
        'company_id' => $providerB->id,
        'discount_rate' => '30.0000',
        'status' => TariffStatus::Active,
    ]);
    $extraA = Tariff::factory()->create([
        'company_id' => $providerA->id,
        'discount_rate' => '5.0000',
        'status' => TariffStatus::Active,
    ]);

    withCurrentCompany($providerA);
    $rowA = app(AssignWorksiteProviderTariff::class)->handle($worksite, $tariffA->id);
    app(AssignWorksiteProviderTariff::class)->handle($worksite, $extraA->id);

    withCurrentCompany($providerB);
    $rowB = app(AssignWorksiteProviderTariff::class)->handle($worksite, $tariffB->id);

    $all = WorksiteProviderTariff::query()
        ->withoutGlobalScopes()
        ->where('worksite_id', $worksite->id)
        ->get();

    expect($all)->toHaveCount(3)
        ->and($all->where('provider_id', $providerA->id)->count())->toBe(2)
        ->and($all->where('provider_id', $providerB->id)->count())->toBe(1)
        ->and($all->where('provider_id', $providerA->id)->where('is_default', true)->count())->toBe(1)
        ->and($all->where('provider_id', $providerB->id)->where('is_default', true)->count())->toBe(1)
        ->and($rowA->fresh()->is_default)->toBeTrue()
        ->and($rowB->fresh()->is_default)->toBeTrue();
});
