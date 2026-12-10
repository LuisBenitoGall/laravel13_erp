<?php

use App\Domains\Admin\Actions\AssignCustomerProviderTariff;
use App\Domains\Admin\Actions\DetachCustomerProviderTariff;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderTariff;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Catalog\Enums\TariffStatus;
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

function actingCustomerTariffUser(Company $company, ?array $permissions = null): User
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

function makeCustomerCp(Company $provider): CustomerProvider
{
    return CustomerProvider::factory()->create([
        'provider_id' => $provider->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
    ]);
}

it('expone rutas admin.customers.tariffs.*', function () {
    expect(Route::has('admin.customers.tariffs.store'))->toBeTrue()
        ->and(Route::has('admin.customers.tariffs.update'))->toBeTrue()
        ->and(Route::has('admin.customers.tariffs.destroy'))->toBeTrue();
});

it('asigna primera tarifa como default y pasa mode none→discount', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerTariffUser($company);
    $cp = makeCustomerCp($company);
    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '10',
        'status' => TariffStatus::Active,
    ]);

    expect($cp->pricing_mode)->toBe(CustomerPricingMode::None);

    $this->post(route('admin.customers.tariffs.store', $cp), [
        'tariff_id' => $tariff->id,
    ])->assertRedirect();

    $assignment = CustomerProviderTariff::query()->where('customer_provider_id', $cp->id)->firstOrFail();

    expect($assignment->is_default)->toBeTrue()
        ->and($assignment->tariff_id)->toBe($tariff->id)
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::Discount);
});

it('segunda tarifa mantiene un solo default; duplicado rechazado', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerTariffUser($company);
    $cp = makeCustomerCp($company);
    $tariffA = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);
    $tariffB = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);

    app(AssignCustomerProviderTariff::class)->handle($cp, $tariffA->id);
    app(AssignCustomerProviderTariff::class)->handle($cp, $tariffB->id);

    expect(CustomerProviderTariff::query()->where('customer_provider_id', $cp->id)->count())->toBe(2)
        ->and(CustomerProviderTariff::query()->where('customer_provider_id', $cp->id)->where('is_default', true)->count())->toBe(1);

    $this->from(route('admin.customers.edit', $cp))
        ->post(route('admin.customers.tariffs.store', $cp), ['tariff_id' => $tariffA->id])
        ->assertRedirect()
        ->assertSessionHasErrors('tariff_id');
});

it('marca default y detach promueve o pasa a none', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerTariffUser($company);
    $cp = makeCustomerCp($company);
    $tariffA = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);
    $tariffB = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);

    $first = app(AssignCustomerProviderTariff::class)->handle($cp, $tariffA->id);
    $second = app(AssignCustomerProviderTariff::class)->handle($cp, $tariffB->id);

    $this->put(route('admin.customers.tariffs.update', [$cp, $second]), [
        'is_default' => true,
    ])->assertRedirect();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();

    $this->delete(route('admin.customers.tariffs.destroy', [$cp, $second]))->assertRedirect();

    expect($first->fresh()->is_default)->toBeTrue()
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::Discount);

    app(DetachCustomerProviderTariff::class)->handle($cp->fresh(), $first->fresh());

    expect(CustomerProviderTariff::query()->where('customer_provider_id', $cp->id)->count())->toBe(0)
        ->and($cp->fresh()->pricing_mode)->toBe(CustomerPricingMode::None);
});

it('rechaza tarifa de otra company o Inactive', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerTariffUser($company);
    $cp = makeCustomerCp($company);

    $foreign = Tariff::factory()->create(['company_id' => $other->id, 'status' => TariffStatus::Active]);
    $inactive = Tariff::factory()->inactive()->create(['company_id' => $company->id]);

    $this->from(route('admin.customers.edit', $cp))
        ->post(route('admin.customers.tariffs.store', $cp), ['tariff_id' => $foreign->id])
        ->assertSessionHasErrors('tariff_id');

    $this->from(route('admin.customers.edit', $cp))
        ->post(route('admin.customers.tariffs.store', $cp), ['tariff_id' => $inactive->id])
        ->assertSessionHasErrors('tariff_id');
});

it('aísla mutaciones del pool entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $cpB = makeCustomerCp($companyB);
    $tariffB = Tariff::factory()->create(['company_id' => $companyB->id, 'status' => TariffStatus::Active]);
    $assignmentB = CustomerProviderTariff::factory()->default()->create([
        'customer_provider_id' => $cpB->id,
        'tariff_id' => $tariffB->id,
    ]);

    actingCustomerTariffUser($companyA);

    $this->post(route('admin.customers.tariffs.store', $cpB), [
        'tariff_id' => $tariffB->id,
    ])->assertNotFound();

    $this->put(route('admin.customers.tariffs.update', [$cpB, $assignmentB]), [
        'is_default' => true,
    ])->assertNotFound();

    $this->delete(route('admin.customers.tariffs.destroy', [$cpB, $assignmentB]))->assertNotFound();

    expect(CustomerProviderTariff::query()->withoutGlobalScopes()->whereKey($assignmentB->id)->exists())->toBeTrue();
});

it('Edit cliente expone assigned_tariffs y tariff_options; Providers/Edit sin tarifas', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerTariffUser($company);
    $cp = makeCustomerCp($company);
    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'name' => 'Mayoristas',
        'discount_rate' => '12.5',
        'status' => TariffStatus::Active,
    ]);

    $this->get(route('admin.customers.edit', $cp))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Customers/Edit')
            ->has('assigned_tariffs', 0)
            ->has('tariff_options', 1)
            ->where('tariff_options.0.value', (string) $tariff->id)
            ->where('can.manage_tariffs', true));

    app(AssignCustomerProviderTariff::class)->handle($cp, $tariff->id);

    $this->get(route('admin.customers.edit', $cp))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('assigned_tariffs', 1)
            ->where('assigned_tariffs.0.is_default', true)
            ->where('assigned_tariffs.0.discount_rate', '12.5000')
            ->has('tariff_options', 0));

    $providersEdit = File::get(resource_path('js/Pages/Admin/Providers/Edit.tsx'));
    expect($providersEdit)->not->toContain('CustomerTariffsPanel')
        ->and($providersEdit)->not->toContain('assigned_tariffs')
        ->and($providersEdit)->not->toContain('/tariffs');
});

it('403 sin customers.update al mutar pool', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingCustomerTariffUser($company, ['companies.access', 'customers.view']);
    $cp = makeCustomerCp($company);
    $tariff = Tariff::factory()->create(['company_id' => $company->id, 'status' => TariffStatus::Active]);

    $this->post(route('admin.customers.tariffs.store', $cp), [
        'tariff_id' => $tariff->id,
    ])->assertForbidden();
});
