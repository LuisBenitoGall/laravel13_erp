<?php

use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Worksite;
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
function actingLinkWorksitesActor(Company $company, array $permissions): User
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

function rawWorksite(int $id): Worksite
{
    return Worksite::query()->withoutGlobalScope('company')->withTrashed()->findOrFail($id);
}

// ── 1.5 Misma company_id en ambos circuitos + 403 sin worksites.view ─────

it('misma company contraparte en cliente y proveedor muestra los mismos CC', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $asCustomer = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);
    $asProvider = CustomerProvider::factory()->create([
        'provider_id' => $counterpart->id,
        'customer_id' => $this->acme->id,
    ]);

    $cc = Worksite::factory()->create([
        'company_id' => $counterpart->id,
        'name' => 'CC Compartido',
    ]);
    Worksite::factory()->create(['company_id' => $this->acme->id, 'name' => 'CC ACME']);

    actingLinkWorksitesActor($this->acme, [
        'customers.view', 'providers.view', 'worksites.view',
    ]);

    $this->getJson(route('admin.customers.worksites.table', $asCustomer))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $cc->id)
        ->assertJsonPath('data.0.name', 'CC Compartido');

    $this->getJson(route('admin.providers.worksites.table', $asProvider->id))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $cc->id);
});

it('403 en el table nested sin worksites.view aunque tenga customers.view', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);

    actingLinkWorksitesActor($this->acme, ['customers.view', 'customers.update']);
    $this->getJson(route('admin.customers.worksites.table', $link))->assertForbidden();
});

it('table OK con customers.view + worksites.view sin update', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $counterpart->id,
    ]);

    actingLinkWorksitesActor($this->acme, ['customers.view', 'worksites.view']);
    $this->getJson(route('admin.customers.worksites.table', $link))->assertOk();
});

it('Edit tutora: can.create_worksites y can.manage_worksites ambas true', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada WCC', 'nif' => 'B71111111'],
        $this->acme,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);

    actingLinkWorksitesActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->get(route('admin.customers.edit', $link))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.create_worksites', true)
            ->where('can.manage_worksites', true));
});

it('Edit no-tutor: can.create_worksites true y can.manage_worksites false', function () {
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada Ajena Props', 'nif' => 'B71112222'],
        $otherTutor,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);

    actingLinkWorksitesActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->get(route('admin.customers.edit', $link))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.create_worksites', true)
            ->where('can.manage_worksites', false));
});

// ── 1.6 Tutelada: create abierto; lifecycle solo tutora ───────────────────

it('no-tutor crea CC de tutelada forzado Active; no muta lifecycle', function () {
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Ajena CC', 'nif' => 'B72222222'],
        $otherTutor,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $existing = Worksite::factory()->create([
        'company_id' => $tutored->id,
        'status' => WorksiteStatus::Active,
    ]);

    actingLinkWorksitesActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.customers.worksites.store', $link), [
        'name' => 'CC Alta Abierta',
        'billing_center' => true,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $created = Worksite::query()->withoutGlobalScope('company')->where('name', 'CC Alta Abierta')->firstOrFail();
    expect($created->company_id)->toBe($tutored->id)
        ->and($created->status)->toBe(WorksiteStatus::Active)
        ->and($created->billing_center)->toBeTrue();

    $this->put(route('admin.customers.worksites.update', [$link, $existing->id]), [
        'name' => 'Hack',
        'billing_center' => false,
        'status' => WorksiteStatus::Inactive->value,
    ])->assertForbidden();

    $this->patchJson(route('admin.customers.worksites.status', [$link, $existing->id]), [
        'status' => WorksiteStatus::Inactive->value,
    ])->assertForbidden();

    $this->delete(route('admin.customers.worksites.destroy', [$link, $existing->id]))->assertForbidden();
});

it('tutor crea y gestiona lifecycle de CC de la tutelada', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tutelada Lifecycle', 'nif' => 'B73333333'],
        $this->acme,
    );
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);

    actingLinkWorksitesActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.customers.worksites.store', $link), [
        'name' => 'CC Tutora',
        'billing_center' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $created = Worksite::query()->withoutGlobalScope('company')->where('name', 'CC Tutora')->firstOrFail();
    expect($created->company_id)->toBe($tutored->id)
        ->and($created->status)->toBe(WorksiteStatus::Active);

    $this->put(route('admin.customers.worksites.update', [$link, $created->id]), [
        'name' => 'CC Tutora Edit',
        'billing_center' => true,
        'status' => WorksiteStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawWorksite($created->id)->name)->toBe('CC Tutora Edit')
        ->and(rawWorksite($created->id)->billing_center)->toBeTrue();

    $this->patchJson(route('admin.customers.worksites.status', [$link, $created->id]), [
        'status' => WorksiteStatus::Inactive->value,
    ])
        ->assertOk()
        ->assertJsonPath('status', WorksiteStatus::Inactive->value);

    expect(rawWorksite($created->id)->status)->toBe(WorksiteStatus::Inactive);

    $this->delete(route('admin.customers.worksites.destroy', [$link, $created->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(rawWorksite($created->id)->trashed())->toBeTrue();
});

// ── 1.7 Cuenta propia: tercero 403; sesión=contraparte OK; Index R-TEN-05 ─

it('tercero no gestiona CC de contraparte con cuenta propia; la propia sí', function () {
    $counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
    $linkAsProvider = CustomerProvider::factory()->create([
        'provider_id' => $counterpart->id,
        'customer_id' => $this->acme->id,
    ]);
    $cc = Worksite::factory()->create(['company_id' => $counterpart->id, 'name' => 'CC Propio']);

    actingLinkWorksitesActor($this->acme, [
        'providers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.providers.worksites.store', $linkAsProvider->id), [
        'name' => 'Intruso',
        'billing_center' => false,
    ])->assertForbidden();

    $this->put(route('admin.providers.worksites.update', [$linkAsProvider->id, $cc->id]), [
        'name' => 'Hack',
        'billing_center' => false,
        'status' => WorksiteStatus::Active->value,
    ])->assertForbidden();

    $selfLink = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $this->acme->id,
    ]);
    $ownCc = Worksite::factory()->create(['company_id' => $this->acme->id, 'name' => 'Mi CC']);

    actingLinkWorksitesActor($this->acme, [
        'customers.update', 'worksites.view', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->post(route('admin.customers.worksites.store', $selfLink), [
        'name' => 'Nuevo propio',
        'billing_center' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(
        Worksite::query()->withoutGlobalScope('company')->where('name', 'Nuevo propio')->value('company_id'),
    )->toBe($this->acme->id);

    $this->put(route('admin.customers.worksites.update', [$selfLink, $ownCc->id]), [
        'name' => 'Mi CC editado',
        'billing_center' => true,
        'status' => WorksiteStatus::Active->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawWorksite($ownCc->id)->name)->toBe('Mi CC editado');
});

it('Index worksites de la tutora no incluye CC de la tutelada', function () {
    $tutored = app(CreateTutoredCompany::class)->handle(
        ['name' => 'Tut Index CC', 'nif' => 'B74444444'],
        $this->acme,
    );
    Worksite::factory()->create(['company_id' => $tutored->id, 'name' => 'Solo tab CP']);
    $own = Worksite::factory()->create(['company_id' => $this->acme->id, 'name' => 'CC ACME Index']);

    actingLinkWorksitesActor($this->acme, [
        'worksites.view', 'worksites.viewAny', 'worksites.create', 'worksites.update', 'worksites.delete',
    ]);

    $this->getJson(route('admin.worksites.table'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id)
        ->assertJsonMissing(['name' => 'Solo tab CP']);
});
