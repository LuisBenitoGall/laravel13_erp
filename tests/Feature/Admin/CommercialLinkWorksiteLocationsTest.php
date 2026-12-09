<?php

use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
function actingLinkLocationsActor(Company $company, array $permissions): User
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

function rawLocation(int $id): WorksiteLocation
{
    return WorksiteLocation::query()->withoutGlobalScope('company')->withTrashed()->findOrFail($id);
}

// ── 1.4 Misma lista vía cliente/proveedor + 403 sin worksites.view ───────

it('misma company contraparte en cliente y proveedor muestra las mismas locations', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $asCustomer = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);
    $asProvider = CustomerProvider::factory()->create([
        'provider_id' => $counterpart->id,
        'customer_id' => $this->acme->id,
    ]);

    $worksite = Worksite::factory()->create([
        'company_id' => $counterpart->id,
        'name' => 'CC Compartido',
    ]);
    $location = WorksiteLocation::factory()->create([
        'company_id' => $counterpart->id,
        'worksite_id' => $worksite->id,
        'address' => 'Calle Compartida 1',
    ]);
    WorksiteLocation::factory()->create([
        'company_id' => $this->acme->id,
        'worksite_id' => Worksite::factory()->create(['company_id' => $this->acme->id])->id,
        'address' => 'Calle ACME',
    ]);

    actingLinkLocationsActor($this->acme, [
        'customers.view', 'providers.view', 'worksites.view',
    ]);

    $this->getJson(route('admin.customers.worksites.locations.table', [$asCustomer, $worksite->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $location->id)
        ->assertJsonPath('data.0.address', 'Calle Compartida 1')
        ->assertJsonMissingPath('data.0.address_label');

    $this->getJson(route('admin.providers.worksites.locations.table', [$asProvider->id, $worksite->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $location->id);

    $this->getJson(route('admin.customers.worksites.locations.table', [
        $asCustomer,
        $worksite->id,
        'filter' => [['field' => 'address', 'type' => 'like', 'value' => 'Compartida']],
    ]))->assertOk()->assertJsonCount(1, 'data');
});

it('403 en el table nested de locations sin worksites.view', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);
    $worksite = Worksite::factory()->create(['company_id' => $counterpart->id]);

    actingLinkLocationsActor($this->acme, ['customers.view', 'customers.update']);
    $this->getJson(route('admin.customers.worksites.locations.table', [$link, $worksite->id]))
        ->assertForbidden();
});

it('worksite ajeno al CP responde 404 en table locations', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);
    $foreign = Worksite::factory()->create(['company_id' => $other->id]);

    actingLinkLocationsActor($this->acme, ['customers.view', 'worksites.view']);
    $this->getJson(route('admin.customers.worksites.locations.table', [$link, $foreign->id]))
        ->assertNotFound();
});

// ── 1.5 Tutelada: create abierto; lifecycle solo tutora ───────────────────

it('no-tutor crea location de CC tutelado; no muta lifecycle', function () {
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Ajena Loc', 'nif' => 'B81111111'],
        $otherTutor,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $worksite = Worksite::factory()->create(['company_id' => $tutored->id]);
    $existing = WorksiteLocation::factory()->create([
        'company_id' => $tutored->id,
        'worksite_id' => $worksite->id,
        'address' => 'Existente',
        'featured' => true,
    ]);

    actingLinkLocationsActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.customers.worksites.locations.store', [$link, $worksite->id]), [
        'address' => 'Nueva abierto',
        'featured' => false,
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $created = WorksiteLocation::query()
        ->withoutGlobalScope('company')
        ->where('address', 'Nueva abierto')
        ->firstOrFail();
    expect($created->worksite_id)->toBe($worksite->id)
        ->and($created->company_id)->toBe($tutored->id);

    $this->put(route('admin.customers.worksites.locations.update', [$link, $worksite->id, $existing->id]), [
        'address' => 'Hack',
        'featured' => true,
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertForbidden();

    $this->patchJson(route('admin.customers.worksites.locations.status', [$link, $worksite->id, $existing->id]), [
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertForbidden();

    $this->delete(route('admin.customers.worksites.locations.destroy', [$link, $worksite->id, $existing->id]))
        ->assertForbidden();

    $this->post(route('admin.customers.worksites.locations.bulk-status', [$link, $worksite->id]), [
        'ids' => [$existing->id],
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertForbidden();

    $this->post(route('admin.customers.worksites.locations.bulk-delete', [$link, $worksite->id]), [
        'ids' => [$existing->id],
    ])->assertForbidden();
});

it('tutor crea y gestiona lifecycle de locations de la tutelada', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tut Loc', 'nif' => 'B82222222'],
        $this->acme,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $worksite = Worksite::factory()->create(['company_id' => $tutored->id]);

    actingLinkLocationsActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.customers.worksites.locations.store', [$link, $worksite->id]), [
        'address' => 'Primera tutora',
        'featured' => false,
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $first = WorksiteLocation::query()
        ->withoutGlobalScope('company')
        ->where('address', 'Primera tutora')
        ->firstOrFail();
    expect($first->featured)->toBeTrue()
        ->and($first->company_id)->toBe($tutored->id);

    $this->put(route('admin.customers.worksites.locations.update', [$link, $worksite->id, $first->id]), [
        'address' => 'Primera editada',
        'featured' => true,
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawLocation($first->id)->address)->toBe('Primera editada');

    $this->patchJson(route('admin.customers.worksites.locations.status', [$link, $worksite->id, $first->id]), [
        'status' => WorksiteLocationStatus::Inactive->value,
    ])
        ->assertOk()
        ->assertJsonPath('status', WorksiteLocationStatus::Inactive->value);

    $second = WorksiteLocation::factory()->create([
        'company_id' => $tutored->id,
        'worksite_id' => $worksite->id,
        'address' => 'Bulk target',
        'status' => WorksiteLocationStatus::Active,
        'featured' => false,
    ]);

    $this->post(route('admin.customers.worksites.locations.bulk-status', [$link, $worksite->id]), [
        'ids' => [$second->id],
        'status' => WorksiteLocationStatus::Inactive->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawLocation($second->id)->status)->toBe(WorksiteLocationStatus::Inactive);

    $this->post(route('admin.customers.worksites.locations.bulk-delete', [$link, $worksite->id]), [
        'ids' => [$second->id],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawLocation($second->id)->trashed())->toBeTrue();

    $this->delete(route('admin.customers.worksites.locations.destroy', [$link, $worksite->id, $first->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(rawLocation($first->id)->trashed())->toBeTrue();
});

// ── 1.6 Cuenta propia: tercero 403; sesión=contraparte OK ─────────────────

it('tercero no gestiona locations de contraparte con cuenta propia; la propia sí', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $linkAsProvider = CustomerProvider::factory()->create([
        'provider_id' => $counterpart->id,
        'customer_id' => $this->acme->id,
    ]);
    $worksite = Worksite::factory()->create(['company_id' => $counterpart->id]);
    $location = WorksiteLocation::factory()->create([
        'company_id' => $counterpart->id,
        'worksite_id' => $worksite->id,
    ]);

    actingLinkLocationsActor($this->acme, [
        'providers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.providers.worksites.locations.store', [$linkAsProvider->id, $worksite->id]), [
        'address' => 'Intruso',
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertForbidden();

    $this->put(route('admin.providers.worksites.locations.update', [$linkAsProvider->id, $worksite->id, $location->id]), [
        'address' => 'Hack',
        'featured' => false,
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertForbidden();

    $selfLink = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $this->acme->id,
    ]);
    $ownWorksite = Worksite::factory()->create(['company_id' => $this->acme->id]);

    actingLinkLocationsActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.customers.worksites.locations.store', [$selfLink, $ownWorksite->id]), [
        'address' => 'Propia OK',
        'featured' => true,
        'status' => WorksiteLocationStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(
        WorksiteLocation::query()->withoutGlobalScope('company')->where('address', 'Propia OK')->value('company_id'),
    )->toBe($this->acme->id);
});
