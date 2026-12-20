<?php

use App\Domains\Admin\Actions\AssignCustomerProviderProfitMargin;
use App\Domains\Admin\Actions\DetachCustomerProviderProfitMargin;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Support\ResolveEffectiveCustomerPricing;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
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

function actingCustomerProfitMarginUser(Company $company, ?array $permissions = null): User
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
        'customers.view',
        'customers.viewAny',
        'customers.create',
        'customers.update',
        'customers.delete',
    ];
    $user->givePermissionTo(
        collect($names)->map(fn (string $name) => Permission::findOrCreate($name))->all(),
    );
    $user->unsetRelation('roles');
    $user->unsetRelation('permissions');

    return $user;
}

function makeCustomerMarginCp(Company $provider): CustomerProvider
{
    return CustomerProvider::factory()->create([
        'provider_id' => $provider->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
    ]);
}

it('expone rutas admin.customers.profit-margins.*', function () {
    expect(Route::has('admin.customers.profit-margins.store'))->toBeTrue()
        ->and(Route::has('admin.customers.profit-margins.update'))->toBeTrue()
        ->and(Route::has('admin.customers.profit-margins.destroy'))->toBeTrue();
});

it('asigna primer margen como default y pasa mode none→margin', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company);
    $cp = makeCustomerMarginCp($company);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '20',
        'status' => ProfitMarginStatus::Active,
    ]);

    expect($cp->pricing_mode)->toBe(CustomerPricingMode::None);

    $this->post(route('admin.customers.profit-margins.store', $cp), [
        'profit_margin_id' => $margin->id,
    ])->assertRedirect();

    $assignment = CustomerProviderProfitMargin::query()
        ->where('customer_provider_id', $cp->id)
        ->firstOrFail();

    expect($assignment->is_default)->toBeTrue()
        ->and($assignment->profit_margin_id)->toBe($margin->id)
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::Margin);
});

it('segunda asignación mantiene un solo default; duplicado rechazado', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company);
    $cp = makeCustomerMarginCp($company);
    $marginA = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);
    $marginB = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);

    app(AssignCustomerProviderProfitMargin::class)->handle($cp, $marginA->id);
    app(AssignCustomerProviderProfitMargin::class)->handle($cp, $marginB->id);

    expect(CustomerProviderProfitMargin::query()->where('customer_provider_id', $cp->id)->count())->toBe(2)
        ->and(CustomerProviderProfitMargin::query()->where('customer_provider_id', $cp->id)->where('is_default', true)->count())->toBe(1);

    $this->from(route('admin.customers.edit', $cp))
        ->post(route('admin.customers.profit-margins.store', $cp), ['profit_margin_id' => $marginA->id])
        ->assertRedirect()
        ->assertSessionHasErrors('profit_margin_id');
});

it('marca default y detach promueve o pasa a none', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company);
    $cp = makeCustomerMarginCp($company);
    $marginA = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);
    $marginB = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);

    $first = app(AssignCustomerProviderProfitMargin::class)->handle($cp, $marginA->id);
    $second = app(AssignCustomerProviderProfitMargin::class)->handle($cp, $marginB->id);

    $this->put(route('admin.customers.profit-margins.update', [$cp, $second]), [
        'is_default' => true,
    ])->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();

    $this->delete(route('admin.customers.profit-margins.destroy', [$cp, $second]))->assertRedirect();

    expect($first->fresh()->is_default)->toBeTrue()
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::Margin);

    app(DetachCustomerProviderProfitMargin::class)->handle($cp->fresh(), $first->fresh());

    expect(CustomerProviderProfitMargin::query()->where('customer_provider_id', $cp->id)->count())->toBe(0)
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::None);
});

it('rechaza margen de otra company o Inactive', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company);
    $cp = makeCustomerMarginCp($company);

    $foreign = ProfitMargin::factory()->create(['company_id' => $other->id, 'status' => ProfitMarginStatus::Active]);
    $inactive = ProfitMargin::factory()->inactive()->create(['company_id' => $company->id]);

    $this->from(route('admin.customers.edit', $cp))
        ->post(route('admin.customers.profit-margins.store', $cp), ['profit_margin_id' => $foreign->id])
        ->assertSessionHasErrors('profit_margin_id');

    $this->from(route('admin.customers.edit', $cp))
        ->post(route('admin.customers.profit-margins.store', $cp), ['profit_margin_id' => $inactive->id])
        ->assertSessionHasErrors('profit_margin_id');
});

it('aísla mutaciones del pool entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $cpB = makeCustomerMarginCp($companyB);
    $marginB = ProfitMargin::factory()->create(['company_id' => $companyB->id, 'status' => ProfitMarginStatus::Active]);
    $assignmentB = CustomerProviderProfitMargin::factory()->default()->create([
        'customer_provider_id' => $cpB->id,
        'profit_margin_id' => $marginB->id,
    ]);

    actingCustomerProfitMarginUser($companyA);

    $this->post(route('admin.customers.profit-margins.store', $cpB), [
        'profit_margin_id' => $marginB->id,
    ])->assertNotFound();

    $this->put(route('admin.customers.profit-margins.update', [$cpB, $assignmentB]), [
        'is_default' => true,
    ])->assertNotFound();

    $this->delete(route('admin.customers.profit-margins.destroy', [$cpB, $assignmentB]))->assertNotFound();

    expect(CustomerProviderProfitMargin::query()->withoutGlobalScopes()->whereKey($assignmentB->id)->exists())->toBeTrue();
});

it('resolve margin lee % del pool default; sin default → PVP', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company);
    $cp = makeCustomerMarginCp($company);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '25.0000',
        'status' => ProfitMarginStatus::Active,
    ]);

    app(AssignCustomerProviderProfitMargin::class)->handle($cp, $margin->id);
    $cp->refresh();

    $effective = app(ResolveEffectiveCustomerPricing::class)->handle($cp);

    expect($effective['mode'])->toBe(CustomerPricingMode::Margin)
        ->and($effective['is_pvp'])->toBeFalse()
        ->and($effective['margin_rate'])->toBe('25.0000')
        ->and($effective['source'])->toBe('customer')
        ->and($effective['profit_margin_id'])->toBe($margin->id)
        ->and($effective['tariff_id'])->toBeNull();

    CustomerProviderProfitMargin::query()->where('customer_provider_id', $cp->id)->delete();
    $cp->forceFill(['pricing_mode' => CustomerPricingMode::Margin])->save();

    $empty = app(ResolveEffectiveCustomerPricing::class)->handle($cp->fresh());

    expect($empty['is_pvp'])->toBeTrue()
        ->and($empty['margin_rate'])->toBeNull()
        ->and($empty['source'])->toBe('pvp')
        ->and($empty['profit_margin_id'])->toBeNull()
        ->and($empty['tariff_id'])->toBeNull();
});

it('Edit cliente expone assigned_profit_margins; Providers/Edit sin márgenes ni radio', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company);
    $cp = makeCustomerMarginCp($company);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'name' => 'Mayoristas',
        'margin_rate' => '12.5',
        'status' => ProfitMarginStatus::Active,
    ]);

    $this->get(route('admin.customers.edit', $cp))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Customers/Edit')
            ->where('customer.pricing_mode', 'none')
            ->has('assigned_profit_margins', 0)
            ->has('profit_margin_options', 1)
            ->where('profit_margin_options.0.value', (string) $margin->id)
            ->where('can.manage_profit_margins', true));

    app(AssignCustomerProviderProfitMargin::class)->handle($cp, $margin->id);

    $this->get(route('admin.customers.edit', $cp))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('customer.pricing_mode', 'margin')
            ->has('assigned_profit_margins', 1)
            ->where('assigned_profit_margins.0.is_default', true)
            ->where('assigned_profit_margins.0.margin_rate', '12.5000')
            ->has('profit_margin_options', 0));

    $providersEdit = File::get(resource_path('js/Pages/Admin/Providers/Edit.tsx'));
    $general = File::get(resource_path('js/Pages/Admin/Customers/components/CommercialLinkGeneral.tsx'));
    $customersEdit = File::get(resource_path('js/Pages/Admin/Customers/Edit.tsx'));

    expect($providersEdit)->not->toContain('CustomerProfitMarginsPanel')
        ->and($providersEdit)->not->toContain('assigned_profit_margins')
        ->and($providersEdit)->not->toContain('/profit-margins')
        ->and($providersEdit)->not->toContain('pricingModeSubmitUrl')
        ->and($general)->toContain("ownSide === 'customer'")
        ->and($customersEdit)->toContain('CustomerProfitMarginsPanel')
        ->and($customersEdit)->toContain("pricing_mode === 'margin'")
        ->and($customersEdit)->toContain("pricing_mode === 'discount'");
});

it('403 sin customers.update al mutar pool', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company, ['companies.access', 'customers.view']);
    $cp = makeCustomerMarginCp($company);
    $margin = ProfitMargin::factory()->create(['company_id' => $company->id, 'status' => ProfitMarginStatus::Active]);

    $this->post(route('admin.customers.profit-margins.store', $cp), [
        'profit_margin_id' => $margin->id,
    ])->assertForbidden();
});

it('update pricing_mode sin margin_rate libre; margin_rate prohibited', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerProfitMarginUser($company);
    $cp = makeCustomerMarginCp($company);

    $this->put(route('admin.customers.update', $cp), [
        'pricing_mode' => CustomerPricingMode::Margin->value,
    ])->assertRedirect();

    expect($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::Margin);

    $this->from(route('admin.customers.edit', $cp))
        ->put(route('admin.customers.update', $cp), [
            'pricing_mode' => CustomerPricingMode::Margin->value,
            'margin_rate' => '25',
        ])
        ->assertSessionHasErrors('margin_rate');
});
