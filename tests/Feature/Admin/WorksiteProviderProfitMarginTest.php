<?php

use App\Domains\Admin\Actions\AssignCustomerProviderProfitMargin;
use App\Domains\Admin\Actions\AssignWorksiteProviderProfitMargin;
use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Actions\DetachWorksiteProviderProfitMargin;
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
use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use App\Domains\Admin\Support\ResolveEffectiveCustomerPricing;
use App\Domains\Admin\Support\ResolveStartingSalePrice;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\ProfitMargin;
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
function actingWorksiteMarginUser(Company $company, ?array $permissions = null): User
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

function makeWorksiteForMarginProvider(Company $provider): Worksite
{
    return Worksite::factory()->create([
        'company_id' => $provider->id,
        'status' => WorksiteStatus::Active,
    ]);
}

function actingWorksiteMarginLinkUser(Company $company): User
{
    return actingWorksiteMarginUser($company, [
        'companies.access',
        'customers.update',
        'worksites.view',
        'worksites.update',
    ]);
}

function makeTutoredWorksiteForMarginProvider(Company $provider): Worksite
{
    $tutored = app(CreateTutoredCompany::class)->handle(
        [
            'name' => 'Tutelada pool margenes '.fake()->unique()->numerify('####'),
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

it('expone rutas admin.worksites.profit-margins.*', function () {
    expect(Route::has('admin.worksites.profit-margins.index'))->toBeTrue()
        ->and(Route::has('admin.worksites.profit-margins.store'))->toBeTrue()
        ->and(Route::has('admin.worksites.profit-margins.update'))->toBeTrue()
        ->and(Route::has('admin.worksites.profit-margins.destroy'))->toBeTrue();
});

it('asigna primer margen como default sin sync pricing_mode del CP', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginLinkUser($company);
    $worksite = makeTutoredWorksiteForMarginProvider($company);
    $cp = CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'pricing_mode' => CustomerPricingMode::None,
    ]);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '15',
        'status' => ProfitMarginStatus::Active,
    ]);

    $this->post(route('admin.worksites.profit-margins.store', $worksite), [
        'profit_margin_id' => $margin->id,
    ])->assertRedirect();

    $assignment = WorksiteProviderProfitMargin::query()
        ->where('worksite_id', $worksite->id)
        ->firstOrFail();

    expect($assignment->is_default)->toBeTrue()
        ->and($assignment->profit_margin_id)->toBe($margin->id)
        ->and($assignment->provider_id)->toBe($company->id)
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::None);
});

it('segunda asignación mantiene un solo default; duplicado rechazado', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginLinkUser($company);
    $worksite = makeTutoredWorksiteForMarginProvider($company);
    $marginA = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);
    $marginB = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);

    app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $marginA->id);
    app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $marginB->id);

    expect(WorksiteProviderProfitMargin::query()->where('worksite_id', $worksite->id)->count())->toBe(2)
        ->and(WorksiteProviderProfitMargin::query()->where('worksite_id', $worksite->id)->where('is_default', true)->count())->toBe(1);

    $this->from(route('admin.customers.index'))
        ->post(route('admin.worksites.profit-margins.store', $worksite), ['profit_margin_id' => $marginA->id])
        ->assertRedirect()
        ->assertSessionHasErrors('profit_margin_id');
});

it('marca default y detach promueve; sin sync mode', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginLinkUser($company);
    $worksite = makeTutoredWorksiteForMarginProvider($company);
    $cp = CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'pricing_mode' => CustomerPricingMode::Margin,
    ]);
    $marginA = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);
    $marginB = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);

    $first = app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $marginA->id);
    $second = app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $marginB->id);

    $this->put(route('admin.worksites.profit-margins.update', [$worksite, $second]), [
        'is_default' => true,
    ])->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();

    $this->delete(route('admin.worksites.profit-margins.destroy', [$worksite, $second]))->assertRedirect();

    expect($first->fresh()->is_default)->toBeTrue()
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::Margin);

    app(DetachWorksiteProviderProfitMargin::class)->handle($worksite, $first->fresh());

    expect(WorksiteProviderProfitMargin::query()->where('worksite_id', $worksite->id)->count())->toBe(0)
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::Margin);
});

it('rechaza margen de otra company o Inactive', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginLinkUser($company);
    $worksite = makeTutoredWorksiteForMarginProvider($company);

    $foreign = ProfitMargin::factory()->create(['company_id' => $other->id, 'status' => ProfitMarginStatus::Active]);
    $inactive = ProfitMargin::factory()->inactive()->create(['company_id' => $company->id]);

    $this->from(route('admin.customers.index'))
        ->post(route('admin.worksites.profit-margins.store', $worksite), ['profit_margin_id' => $foreign->id])
        ->assertSessionHasErrors('profit_margin_id');

    $this->from(route('admin.customers.index'))
        ->post(route('admin.worksites.profit-margins.store', $worksite), ['profit_margin_id' => $inactive->id])
        ->assertSessionHasErrors('profit_margin_id');
});

it('aísla mutaciones del pool entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $worksiteB = makeWorksiteForMarginProvider($companyB);
    $marginB = ProfitMargin::factory()->create(['company_id' => $companyB->id, 'status' => ProfitMarginStatus::Active]);
    $assignmentB = WorksiteProviderProfitMargin::factory()->default()->create([
        'worksite_id' => $worksiteB->id,
        'provider_id' => $companyB->id,
        'profit_margin_id' => $marginB->id,
    ]);

    actingWorksiteMarginUser($companyA);

    // Store: CC ajeno → 403 (authz). Update/destroy: assignment de otro provider → 404 (scope).
    $this->post(route('admin.worksites.profit-margins.store', $worksiteB), [
        'profit_margin_id' => $marginB->id,
    ])->assertForbidden();

    $this->put(route('admin.worksites.profit-margins.update', [$worksiteB, $assignmentB]), [
        'is_default' => true,
    ])->assertNotFound();

    $this->delete(route('admin.worksites.profit-margins.destroy', [$worksiteB, $assignmentB]))
        ->assertNotFound();

    expect(WorksiteProviderProfitMargin::query()->withoutGlobalScopes()->whereKey($assignmentB->id)->exists())->toBeTrue();
});

it('cascada resolve margin CC → CP → PVP y StartingSalePrice usa worksite', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginUser($company);

    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);
    $cp = CustomerProvider::factory()->create([
        'provider_id' => $company->id,
        'customer_id' => $customer->id,
        'pricing_mode' => CustomerPricingMode::None,
    ]);
    $worksite = makeWorksiteForMarginProvider($company);

    $cpMargin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '10.0000',
        'status' => ProfitMarginStatus::Active,
    ]);
    $wsMargin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '20.0000',
        'status' => ProfitMarginStatus::Active,
    ]);

    app(AssignCustomerProviderProfitMargin::class)->handle($cp, $cpMargin->id);
    $cp->refresh();
    expect($cp->pricing_mode)->toBe(CustomerPricingMode::Margin);

    $withoutWs = app(ResolveEffectiveCustomerPricing::class)->handle($cp, $worksite);
    expect($withoutWs['source'])->toBe('customer')
        ->and($withoutWs['margin_rate'])->toBe('10.0000')
        ->and($withoutWs['profit_margin_id'])->toBe($cpMargin->id)
        ->and($withoutWs['tariff_id'])->toBeNull();

    app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $wsMargin->id);

    $withWs = app(ResolveEffectiveCustomerPricing::class)->handle($cp, $worksite);
    expect($withWs['source'])->toBe('worksite')
        ->and($withWs['margin_rate'])->toBe('20.0000')
        ->and($withWs['profit_margin_id'])->toBe($wsMargin->id)
        ->and($withWs['tariff_id'])->toBeNull();

    $product = Product::factory()->create(['company_id' => $company->id]);
    ProductPrice::factory()->forProduct($product)->current()->create([
        'base_sale_price' => '100.000',
    ]);
    $product = $product->fresh(['currentPrice']);

    $sale = app(ResolveStartingSalePrice::class)->handle($product, $cp, $worksite);

    expect($sale['resolved_price'])->toBe('120.000')
        ->and($sale['origin'])->toBe(StartingSalePriceOrigin::SheetMargin)
        ->and($sale['breakdown']['sheet_source'])->toBe('worksite')
        ->and($sale['breakdown']['margin_rate'])->toBe('20.0000');
});

it('UI: modal márgenes en circuito cliente; sin pestaña en Worksites/Edit; gating pricingMode', function () {
    $customersEdit = File::get(resource_path('js/Pages/Admin/Customers/Edit.tsx'));
    $providersEdit = File::get(resource_path('js/Pages/Admin/Providers/Edit.tsx'));
    $worksitesEdit = File::get(resource_path('js/Pages/Admin/Worksites/Edit.tsx'));
    $worksitesTab = File::get(resource_path('js/Pages/Admin/Customers/components/CommercialLinkWorksitesTab.tsx'));
    $worksitesPanel = File::get(resource_path('js/Pages/Admin/Customers/components/CommercialLinkWorksitesPanel.tsx'));
    $marginsDialog = File::get(resource_path('js/Pages/Admin/Worksites/components/WorksiteProfitMarginsDialog.tsx'));
    $marginsHook = File::get(resource_path('js/Pages/Admin/Worksites/hooks/useWorksiteProfitMarginPool.ts'));

    expect($customersEdit)->toContain('pricingMode={customer.pricing_mode}')
        ->and($providersEdit)->not->toContain('pricingMode')
        ->and($providersEdit)->not->toContain('WorksiteProfitMarginsDialog')
        ->and($worksitesEdit)->not->toContain('profit-margins')
        ->and($worksitesEdit)->not->toContain('WorksiteProfitMarginsDialog')
        ->and($worksitesTab)->toContain('WorksiteProfitMarginsDialog')
        ->and($worksitesTab)->toContain('pricingMode')
        ->and($worksitesPanel)->toContain("pricingMode === 'discount'")
        ->and($worksitesPanel)->toContain("pricingMode === 'margin'")
        ->and($marginsDialog)->toContain('ConfirmDialog')
        ->and($marginsDialog)->toContain('marcar_por_defecto')
        ->and($marginsDialog)->toContain('<table')
        ->and($marginsDialog)->toContain('useWorksiteProfitMarginPool')
        ->and($marginsHook)->toContain('getJson');
});

it('403 sin worksites.update al mutar pool', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginUser($company, ['companies.access', 'customers.update', 'worksites.view']);
    $worksite = makeTutoredWorksiteForMarginProvider($company);
    $margin = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);

    $this->post(route('admin.worksites.profit-margins.store', $worksite), [
        'profit_margin_id' => $margin->id,
    ])->assertForbidden();
});

it('403 dueño sobre CC propio al mutar o listar pool de márgenes', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginUser($company);
    $worksite = makeWorksiteForMarginProvider($company);
    $margin = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);
    $assignment = WorksiteProviderProfitMargin::factory()->default()->create([
        'worksite_id' => $worksite->id,
        'provider_id' => $company->id,
        'profit_margin_id' => $margin->id,
    ]);

    $this->getJson(route('admin.worksites.profit-margins.index', $worksite))->assertForbidden();
    $this->post(route('admin.worksites.profit-margins.store', $worksite), [
        'profit_margin_id' => $margin->id,
    ])->assertForbidden();
    $this->put(route('admin.worksites.profit-margins.update', [$worksite, $assignment]), [
        'is_default' => true,
    ])->assertForbidden();
    $this->delete(route('admin.worksites.profit-margins.destroy', [$worksite, $assignment]))->assertForbidden();

    expect(WorksiteProviderProfitMargin::query()->whereKey($assignment->id)->exists())->toBeTrue();
});

it('index JSON expone assigned_profit_margins y options', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingWorksiteMarginLinkUser($company);
    $worksite = makeTutoredWorksiteForMarginProvider($company);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'name' => 'Obra especial',
        'margin_rate' => '8.5',
        'status' => ProfitMarginStatus::Active,
    ]);

    $this->getJson(route('admin.worksites.profit-margins.index', $worksite))
        ->assertOk()
        ->assertJsonCount(0, 'assigned_profit_margins')
        ->assertJsonCount(1, 'profit_margin_options')
        ->assertJsonPath('profit_margin_options.0.value', (string) $margin->id);

    app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $margin->id);

    $this->getJson(route('admin.worksites.profit-margins.index', $worksite))
        ->assertOk()
        ->assertJsonCount(1, 'assigned_profit_margins')
        ->assertJsonPath('assigned_profit_margins.0.is_default', true)
        ->assertJsonPath('assigned_profit_margins.0.margin_rate', '8.5000')
        ->assertJsonCount(0, 'profit_margin_options');
});

it('tutor muta pool sobre CC de tutelada vía commercial-link (sin Policy update del CC)', function () {
    $provider = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada Márgenes CC', 'nif' => 'B83333333'],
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
    $marginA = ProfitMargin::factory()->create([
        'company_id' => $provider->id,
        'margin_rate' => '12.0000',
        'status' => ProfitMarginStatus::Active,
    ]);
    $marginB = ProfitMargin::factory()->create([
        'company_id' => $provider->id,
        'margin_rate' => '18.0000',
        'status' => ProfitMarginStatus::Active,
    ]);

    // Spatie worksites.update habilita allowsManageWorksites; Policy update del CC ajeno no aplica.
    actingWorksiteMarginUser($provider, [
        'companies.access',
        'customers.update',
        'worksites.view',
        'worksites.update',
    ]);

    $this->post(route('admin.worksites.profit-margins.store', $worksite->id), [
        'profit_margin_id' => $marginA->id,
    ])->assertRedirect();

    $first = WorksiteProviderProfitMargin::query()
        ->withoutGlobalScopes()
        ->where('worksite_id', $worksite->id)
        ->where('provider_id', $provider->id)
        ->where('profit_margin_id', $marginA->id)
        ->firstOrFail();

    expect($first->is_default)->toBeTrue()
        ->and((int) $first->worksite_id)->toBe($worksite->id)
        ->and((int) $first->provider_id)->toBe($provider->id);

    app(AssignWorksiteProviderProfitMargin::class)->handle(
        Worksite::query()->withoutGlobalScope('company')->findOrFail($worksite->id),
        $marginB->id,
    );
    $second = WorksiteProviderProfitMargin::query()
        ->where('worksite_id', $worksite->id)
        ->where('profit_margin_id', $marginB->id)
        ->firstOrFail();

    $this->put(route('admin.worksites.profit-margins.update', [$worksite->id, $second]), [
        'is_default' => true,
    ])->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();

    $this->getJson(route('admin.worksites.profit-margins.index', $worksite->id))
        ->assertOk()
        ->assertJsonCount(2, 'assigned_profit_margins');
});

it('no-tutor no muta pool sobre CC de tutelada ajena', function () {
    $provider = Company::factory()->create(['status' => CompanyStatus::Active]);
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada Ajena Márgenes', 'nif' => 'B84444444'],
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
    $margin = ProfitMargin::factory()->create([
        'company_id' => $provider->id,
        'status' => ProfitMarginStatus::Active,
    ]);

    actingWorksiteMarginUser($provider, [
        'companies.access',
        'customers.update',
        'worksites.view',
        'worksites.update',
    ]);

    $this->post(route('admin.worksites.profit-margins.store', $worksite->id), [
        'profit_margin_id' => $margin->id,
    ])->assertForbidden();
});

it('dos providers mantienen pools y defaults independientes sobre el mismo worksite', function () {
    $providerA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $providerB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $worksite = Worksite::factory()->create([
        'company_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'status' => WorksiteStatus::Active,
    ]);
    $marginA = ProfitMargin::factory()->create([
        'company_id' => $providerA->id,
        'margin_rate' => '10.0000',
        'status' => ProfitMarginStatus::Active,
    ]);
    $marginB = ProfitMargin::factory()->create([
        'company_id' => $providerB->id,
        'margin_rate' => '30.0000',
        'status' => ProfitMarginStatus::Active,
    ]);
    $extraA = ProfitMargin::factory()->create([
        'company_id' => $providerA->id,
        'margin_rate' => '5.0000',
        'status' => ProfitMarginStatus::Active,
    ]);

    withCurrentCompany($providerA);
    $rowA = app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $marginA->id);
    app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $extraA->id);

    withCurrentCompany($providerB);
    $rowB = app(AssignWorksiteProviderProfitMargin::class)->handle($worksite, $marginB->id);

    $all = WorksiteProviderProfitMargin::query()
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
