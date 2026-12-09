<?php

use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\WorkplaceStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Country;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Province;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Town;
use App\Domains\Admin\Models\Workplace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);

    $this->acme = Company::factory()->create(['status' => CompanyStatus::Active]);
});

/**
 * @param  list<string>  $permissions
 */
function actingLinkWorkplacesActor(Company $company, array $permissions): User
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

function rawWorkplace(int $id): Workplace
{
    return Workplace::query()->withoutGlobalScope('company')->withTrashed()->findOrFail($id);
}

// ── 4.1 Misma company_id en ambos circuitos ──────────────────────────────

it('misma company contraparte en cliente y proveedor muestra las mismas sedes', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $asCustomer = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);
    $asProvider = CustomerProvider::factory()->create([
        'provider_id' => $counterpart->id,
        'customer_id' => $this->acme->id,
    ]);

    $sede = Workplace::factory()->create([
        'company_id' => $counterpart->id,
        'name' => 'Sede Compartida',
    ]);
    Workplace::factory()->create(['company_id' => $this->acme->id, 'name' => 'Sede ACME']);

    actingLinkWorkplacesActor($this->acme, [
        'customers.view', 'providers.view', 'workplaces.view',
    ]);

    $this->getJson(route('admin.customers.workplaces.table', $asCustomer))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $sede->id)
        ->assertJsonPath('data.0.name', 'Sede Compartida');

    $this->getJson(route('admin.providers.workplaces.table', $asProvider->id))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $sede->id);
});

// ── 4.2 Lectura: circuito.view + workplaces.view (no exige update) ───────

it('table OK con customers.view + workplaces.view sin update', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);

    actingLinkWorkplacesActor($this->acme, ['customers.view', 'workplaces.view']);
    $this->getJson(route('admin.customers.workplaces.table', $link))->assertOk();
});

it('403 en el table nested sin workplaces.view aunque tenga customers.view', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);

    actingLinkWorkplacesActor($this->acme, ['customers.view', 'customers.update']);
    $this->getJson(route('admin.customers.workplaces.table', $link))->assertForbidden();
});

it('403 en el table nested sin customers.view aunque tenga workplaces.view', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);

    actingLinkWorkplacesActor($this->acme, ['workplaces.view', 'customers.update']);
    $this->getJson(route('admin.customers.workplaces.table', $link))->assertForbidden();
});

it('Edit expone can.manage_workplaces solo con perímetro y permisos', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada W', 'nif' => 'B11111111'],
        $this->acme,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);

    actingLinkWorkplacesActor($this->acme, [
        'customers.update', 'workplaces.view', 'workplaces.create', 'workplaces.update', 'workplaces.delete',
    ]);

    $this->get(route('admin.customers.edit', $link))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.manage_workplaces', true));
});

// ── 4.3 Tutelada: tutor muta OK; no-tutor 403 ────────────────────────────

it('tutor crea sede de la tutelada con company_id = tutelada', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada Alta', 'nif' => 'B22222222'],
        $this->acme,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);

    actingLinkWorkplacesActor($this->acme, [
        'customers.update', 'workplaces.view', 'workplaces.create', 'workplaces.update', 'workplaces.delete',
    ]);

    $this->post(route('admin.customers.workplaces.store', $link), [
        'name' => 'Sede Tutelada',
        'featured' => true,
        'status' => WorkplaceStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $created = Workplace::query()->withoutGlobalScope('company')->where('name', 'Sede Tutelada')->firstOrFail();
    expect($created->company_id)->toBe($tutored->id)
        ->and($created->featured)->toBeTrue();
});

it('no-tutor no muta sedes de una tutelada ajena', function () {
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Ajena', 'nif' => 'B33333333'],
        $otherTutor,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $sede = Workplace::factory()->create(['company_id' => $tutored->id]);

    actingLinkWorkplacesActor($this->acme, [
        'customers.update', 'workplaces.view', 'workplaces.create', 'workplaces.update', 'workplaces.delete',
    ]);

    $this->post(route('admin.customers.workplaces.store', $link), [
        'name' => 'No debe',
        'status' => WorkplaceStatus::Active->value,
    ])->assertForbidden();

    $this->put(route('admin.customers.workplaces.update', [$link, $sede->id]), [
        'name' => 'Hack',
        'status' => WorkplaceStatus::Active->value,
        'featured' => false,
    ])->assertForbidden();

    $this->delete(route('admin.customers.workplaces.destroy', [$link, $sede->id]))->assertForbidden();
});

// ── 4.4 Cuenta propia: tercero 403; sesión=contraparte OK ────────────────

it('tercero no gestiona sedes de contraparte con cuenta propia; la propia sí', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $linkAsProvider = CustomerProvider::factory()->create([
        'provider_id' => $counterpart->id,
        'customer_id' => $this->acme->id,
    ]);
    $sede = Workplace::factory()->create(['company_id' => $counterpart->id, 'name' => 'Sede Propia']);

    actingLinkWorkplacesActor($this->acme, [
        'providers.update', 'workplaces.view', 'workplaces.create', 'workplaces.update', 'workplaces.delete',
    ]);

    $this->post(route('admin.providers.workplaces.store', $linkAsProvider->id), [
        'name' => 'Intruso',
        'status' => WorkplaceStatus::Active->value,
    ])->assertForbidden();

    $this->put(route('admin.providers.workplaces.update', [$linkAsProvider->id, $sede->id]), [
        'name' => 'Hack',
        'status' => WorkplaceStatus::Active->value,
        'featured' => false,
    ])->assertForbidden();

    // Sesión = contraparte (D2b): vínculo con customer_id = sesión (misma company).
    $selfLink = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $this->acme->id,
    ]);
    $ownSede = Workplace::factory()->create(['company_id' => $this->acme->id, 'name' => 'Mi sede']);

    actingLinkWorkplacesActor($this->acme, [
        'customers.update', 'workplaces.view', 'workplaces.create', 'workplaces.update', 'workplaces.delete',
    ]);

    $this->post(route('admin.customers.workplaces.store', $selfLink), [
        'name' => 'Nueva propia',
        'status' => WorkplaceStatus::Active->value,
        'featured' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(
        Workplace::query()->withoutGlobalScope('company')->where('name', 'Nueva propia')->value('company_id'),
    )->toBe($this->acme->id);

    $this->put(route('admin.customers.workplaces.update', [$selfLink, $ownSede->id]), [
        'name' => 'Mi sede editada',
        'status' => WorkplaceStatus::Active->value,
        'featured' => true,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawWorkplace($ownSede->id)->name)->toBe('Mi sede editada');
});

// ── 4.5 Index tutora no lista sedes de tutelada ──────────────────────────

it('Index workplaces de la tutora no incluye sedes de la tutelada', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tut Index', 'nif' => 'B44444444'],
        $this->acme,
    );
    Workplace::factory()->create(['company_id' => $tutored->id, 'name' => 'Solo tab CP']);
    $own = Workplace::factory()->create(['company_id' => $this->acme->id, 'name' => 'Sede ACME Index']);

    actingLinkWorkplacesActor($this->acme, [
        'workplaces.view', 'workplaces.viewAny', 'workplaces.create', 'workplaces.update', 'workplaces.delete',
    ]);

    $this->getJson(route('admin.workplaces.table'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id)
        ->assertJsonMissing(['name' => 'Solo tab CP']);
});

// ── 4.6 Featured único + soft delete ────────────────────────────────────

it('featured único por company contraparte y soft delete desde el tab', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tut Feat', 'nif' => 'B55555555'],
        $this->acme,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $first = Workplace::factory()->create([
        'company_id' => $tutored->id,
        'name' => 'Primera',
        'featured' => true,
    ]);

    actingLinkWorkplacesActor($this->acme, [
        'customers.update', 'workplaces.view', 'workplaces.create', 'workplaces.update', 'workplaces.delete',
    ]);

    $this->post(route('admin.customers.workplaces.store', $link), [
        'name' => 'Segunda',
        'featured' => true,
        'status' => WorkplaceStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawWorkplace($first->id)->featured)->toBeFalse();
    $second = Workplace::query()->withoutGlobalScope('company')->where('name', 'Segunda')->firstOrFail();
    expect($second->featured)->toBeTrue()
        ->and($second->company_id)->toBe($tutored->id);

    $this->delete(route('admin.customers.workplaces.destroy', [$link, $second->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(rawWorkplace($second->id)->trashed())->toBeTrue();
});

// ── Toggle status nested ─────────────────────────────────────────────────

it('tutor hace PATCH status nested y persiste; tercero 403', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tut Status', 'nif' => 'B66666666'],
        $this->acme,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $sede = Workplace::factory()->create([
        'company_id' => $tutored->id,
        'status' => WorkplaceStatus::Active,
    ]);

    actingLinkWorkplacesActor($this->acme, [
        'customers.update', 'workplaces.view', 'workplaces.update',
    ]);

    $this->patchJson(route('admin.customers.workplaces.status', [$link, $sede->id]), [
        'status' => WorkplaceStatus::Inactive->value,
    ])
        ->assertOk()
        ->assertJsonPath('status', WorkplaceStatus::Inactive->value);

    expect(rawWorkplace($sede->id)->status)->toBe(WorkplaceStatus::Inactive);

    // Tercero: ACME no es tutora de una cuenta propia ajena
    $ownAccount = Company::factory()->create(['status' => CompanyStatus::Active]);
    $thirdLink = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $ownAccount->id,
    ]);
    $foreignSede = Workplace::factory()->create([
        'company_id' => $ownAccount->id,
        'status' => WorkplaceStatus::Active,
    ]);

    $this->patchJson(route('admin.customers.workplaces.status', [$thirdLink, $foreignSede->id]), [
        'status' => WorkplaceStatus::Inactive->value,
    ])->assertForbidden();

    expect(rawWorkplace($foreignSede->id)->status)->toBe(WorkplaceStatus::Active);
});

it('tab CP: table JSON con filtros geo (población / address) y columnas sueltas', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);

    $country = Country::factory()->create(['name' => 'España']);
    $province = Province::factory()->create(['country_id' => $country->id, 'name' => 'Madrid']);
    $town = Town::factory()->create(['province_id' => $province->id, 'name' => 'Alcalá']);

    $match = Workplace::factory()->create([
        'company_id' => $counterpart->id,
        'name' => 'Sede filtrable',
        'address' => 'Calle Mayor 1',
        'cp' => '28801',
        'town_id' => $town->id,
    ]);
    Workplace::factory()->create([
        'company_id' => $counterpart->id,
        'name' => 'Sin geo',
        'address' => 'Polígono',
        'cp' => '28080',
        'town_id' => null,
    ]);

    actingLinkWorkplacesActor($this->acme, [
        'customers.view', 'workplaces.view',
    ]);

    $this->getJson(route('admin.customers.workplaces.table', [
        $link,
        'filter' => [['field' => 'town_name', 'type' => 'like', 'value' => 'Alcal']],
    ]))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $match->id)
        ->assertJsonPath('data.0.address', 'Calle Mayor 1')
        ->assertJsonPath('data.0.town_name', 'Alcalá')
        ->assertJsonPath('data.0.province_name', 'Madrid')
        ->assertJsonPath('data.0.country_name', 'España');

    $this->getJson(route('admin.customers.workplaces.table', [
        $link,
        'filter' => [['field' => 'address', 'type' => 'like', 'value' => 'Mayor']],
    ]))->assertOk()->assertJsonPath('total', 1);

    $panel = file_get_contents(resource_path(
        'js/Pages/Admin/Customers/components/CommercialLinkWorkplacesPanel.tsx',
    ));
    expect($panel)->toContain("field: 'address'")
        ->and($panel)->toContain("field: 'province_name'")
        ->and($panel)->toContain("field: 'country_name'")
        ->and($panel)->toContain("t('cp')")
        ->and($panel)->not->toContain("t('codigo_postal')");
});
