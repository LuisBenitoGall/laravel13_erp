<?php

use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Models\Phone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
function actingLinkUsersActor(Company $company, array $permissions): User
{
    if (! Module::query()->where('slug', 'companies')->exists()) {
        Module::factory()->create([
            'slug' => 'companies',
            'level' => ModuleLevel::Basic,
            'status' => ModuleStatus::Active,
        ]);
    }
    enableModuleForCompany($company, 'companies');

    $user = User::factory()->create(['status' => true, 'email' => 'actor@acme.test']);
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

function tutoredCounterpartOf(Company $tutor, string $nif): Company
{
    return app(CreateTutoredCompany::class)->handle(['name' => "Tutelada {$nif}", 'nif' => $nif], $tutor);
}

function linkContact(Company $company, array $attributes = [], ?string $position = null): User
{
    $user = User::factory()->create($attributes);
    $company->users()->attach($user->id, ['position' => $position]);

    return $user;
}

function rolesAndPermissionsOf(User $user): int
{
    $type = $user->getMorphClass();

    return DB::table(config('permission.table_names.model_has_roles'))
        ->where('model_type', $type)->where('model_id', $user->id)->count()
        + DB::table(config('permission.table_names.model_has_permissions'))
            ->where('model_type', $type)->where('model_id', $user->id)->count();
}

// ── 4.1 Listado solo contraparte; 403 sin update del circuito ───────────

it('cliente: lista solo usuarios de la contraparte con cargo y todos los teléfonos', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $customer->id]);

    $contact = linkContact($customer, ['name' => 'Ana', 'surname' => 'Pérez', 'email' => 'ana@cliente.test'], 'Compras');
    Phone::factory()->create(['phoneable_id' => $contact->id, 'e164' => '+34600000002']);
    Phone::factory()->primary()->create(['phoneable_id' => $contact->id, 'e164' => '+34600000001']);
    linkContact($other, ['email' => 'ajeno@otro.test']);

    actingLinkUsersActor($acme, ['customers.update']);

    $this->getJson(route('admin.customers.users.table', $link))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.full_name', 'Ana Pérez')
        ->assertJsonPath('data.0.position', 'Compras')
        ->assertJsonPath('data.0.email', 'ana@cliente.test')
        ->assertJsonPath('data.0.phones', '+34600000001, +34600000002')
        ->assertJsonMissing(['email' => 'ajeno@otro.test'])
        ->assertJsonMissing(['email' => 'actor@acme.test']);
});

it('proveedor: lista usuarios de la empresa proveedora, no los de la sesión', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $supplier = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create(['provider_id' => $supplier->id, 'customer_id' => $acme->id]);
    linkContact($supplier, ['email' => 'ventas@proveedor.test'], 'Ventas');

    actingLinkUsersActor($acme, ['providers.update']);

    $this->getJson(route('admin.providers.users.table', $link->id))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'ventas@proveedor.test')
        ->assertJsonPath('data.0.position', 'Ventas');
});

it('403 en el tab sin update del circuito (view no basta; cada circuito su llave)', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $customerLink = CustomerProvider::factory()->create([
        'provider_id' => $acme->id,
        'customer_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
    ]);
    $providerLink = CustomerProvider::factory()->create([
        'provider_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
        'customer_id' => $acme->id,
    ]);

    actingLinkUsersActor($acme, ['customers.view', 'customers.viewAny', 'providers.update']);

    $this->getJson(route('admin.customers.users.table', $customerLink))->assertForbidden();
    $this->getJson(route('admin.providers.users.table', $providerLink->id))->assertOk();
});

// ── 4.2 No tutelada (o tutelada por otra): solo lectura ─────────────────

it('contraparte con cuenta propia: listado OK, sin manage y mutaciones 403', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);
    $link = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $customer->id]);
    $contact = linkContact($customer, ['name' => 'Original']);

    actingLinkUsersActor($acme, ['customers.update']);

    $this->getJson(route('admin.customers.users.table', $link))->assertOk()->assertJsonCount(1, 'data');
    $this->get(route('admin.customers.edit', $link))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Customers/Edit')
            ->where('can.manage_users', false));

    $this->post(route('admin.customers.users.store', $link), [
        'name' => 'Nuevo', 'email' => 'nuevo@cliente.test',
    ])->assertForbidden();
    $this->put(route('admin.customers.users.update', [$link, $contact->id]), ['name' => 'Cambiado'])
        ->assertForbidden();
    $this->delete(route('admin.customers.users.destroy', [$link, $contact->id]))->assertForbidden();

    expect(User::query()->where('email', 'nuevo@cliente.test')->exists())->toBeFalse()
        ->and($contact->refresh()->name)->toBe('Original')
        ->and($customer->users()->whereKey($contact->id)->exists())->toBeTrue();
});

it('tutelada por otra company: ni la sesión ni Super Admin gestionan (403)', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $foreignTutored = tutoredCounterpartOf($otherTutor, '11111111H');
    $link = CustomerProvider::factory()->create(['provider_id' => $foreignTutored->id, 'customer_id' => $acme->id]);
    $contact = linkContact($foreignTutored);

    $actor = actingLinkUsersActor($acme, ['providers.update']);
    setPermissionsTeamId(null);
    $actor->assignRole(Role::SUPER_ADMIN);
    $actor->unsetRelation('roles');

    $this->get(route('admin.providers.edit', $link->id))
        ->assertInertia(fn (Assert $page) => $page->where('can.manage_users', false));
    $this->post(route('admin.providers.users.store', $link->id), [
        'name' => 'Nuevo', 'email' => 'nuevo@proveedor.test',
    ])->assertForbidden();
    $this->delete(route('admin.providers.users.destroy', [$link->id, $contact->id]))->assertForbidden();

    expect($foreignTutored->users()->whereKey($contact->id)->exists())->toBeTrue();
});

// ── 4.3 Tutelada por la sesión: alta sin roles, update, detach ──────────

it('tutora da de alta un contacto nuevo sin roles ni permisos ERP', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = tutoredCounterpartOf($acme, '22222222J');
    $link = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $tutored->id]);

    actingLinkUsersActor($acme, ['customers.update']);

    $this->get(route('admin.customers.edit', $link))
        ->assertInertia(fn (Assert $page) => $page->where('can.manage_users', true));

    $this->post(route('admin.customers.users.store', $link), [
        'name' => 'Luisa',
        'surname' => 'Gómez',
        'email' => 'luisa@tutelada.test',
        'position' => 'Gerente',
    ])->assertRedirect()->assertSessionHas('success', __('usuario_creado'));

    $contact = User::query()->where('email', 'luisa@tutelada.test')->firstOrFail();

    expect($tutored->users()->whereKey($contact->id)->first()?->pivot->position)->toBe('Gerente')
        ->and($contact->surname)->toBe('Gómez')
        ->and($contact->is_admin)->toBeFalse()
        ->and($contact->getAttributes()['password'])->toBeNull()
        ->and(rolesAndPermissionsOf($contact))->toBe(0)
        ->and($contact->companies()->pluck('companies.id')->all())->toBe([$tutored->id]);
});

it('tutora vincula un email existente sin roles; ya vinculado o eliminado → 422', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = tutoredCounterpartOf($acme, '33333333P');
    $link = CustomerProvider::factory()->create(['provider_id' => $tutored->id, 'customer_id' => $acme->id]);
    $elsewhere = Company::factory()->create(['status' => CompanyStatus::Active]);
    $existing = linkContact($elsewhere, ['email' => 'multi@empresa.test', 'name' => 'Previo']);
    User::factory()->create(['email' => 'borrado@empresa.test'])->delete();

    actingLinkUsersActor($acme, ['providers.update']);

    $this->post(route('admin.providers.users.store', $link->id), [
        'name' => 'Ignorado', 'email' => 'multi@empresa.test', 'position' => 'Comercial',
    ])->assertRedirect()->assertSessionHas('success', __('usuario_vinculado_empresa'));

    expect($tutored->users()->whereKey($existing->id)->first()?->pivot->position)->toBe('Comercial')
        ->and($existing->refresh()->name)->toBe('Previo')
        ->and(rolesAndPermissionsOf($existing))->toBe(0);

    $this->post(route('admin.providers.users.store', $link->id), [
        'name' => 'Otra vez', 'email' => 'multi@empresa.test',
    ])->assertSessionHasErrors(['email' => __('usuario_ya_vinculado_empresa')]);

    $this->post(route('admin.providers.users.store', $link->id), [
        'name' => 'Borrado', 'email' => 'borrado@empresa.test',
    ])->assertSessionHasErrors(['email' => __('usuario_email_conflicto_eliminado')]);

    expect(User::withTrashed()->where('email', 'borrado@empresa.test')->first()?->trashed())->toBeTrue();
});

it('tutora edita nombre, apellidos y cargo; el email no cambia', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = tutoredCounterpartOf($acme, '44444444A');
    $link = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $tutored->id]);
    $contact = linkContact($tutored, ['name' => 'Viejo', 'email' => 'fijo@tutelada.test'], 'Antes');

    actingLinkUsersActor($acme, ['customers.update']);

    $this->put(route('admin.customers.users.update', [$link, $contact->id]), [
        'name' => 'Nuevo',
        'surname' => 'Apellido',
        'position' => 'Después',
        'email' => 'cambiado@tutelada.test',
    ])->assertRedirect()->assertSessionHas('success', __('usuario_actualizado'));

    $contact->refresh();

    expect($contact->name)->toBe('Nuevo')
        ->and($contact->surname)->toBe('Apellido')
        ->and($contact->email)->toBe('fijo@tutelada.test')
        ->and($tutored->users()->whereKey($contact->id)->first()?->pivot->position)->toBe('Después');
});

it('Eliminar desvincula de la tutelada y conserva el User', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = tutoredCounterpartOf($acme, '55555555K');
    $link = CustomerProvider::factory()->create(['provider_id' => $tutored->id, 'customer_id' => $acme->id]);
    $contact = linkContact($tutored);

    actingLinkUsersActor($acme, ['providers.update']);

    $this->delete(route('admin.providers.users.destroy', [$link->id, $contact->id]))
        ->assertRedirect()
        ->assertSessionHas('success', __('usuario_desvinculado_empresa'));

    expect($tutored->users()->whereKey($contact->id)->exists())->toBeFalse()
        ->and(User::query()->whereKey($contact->id)->exists())->toBeTrue();
});

it('alta valida nombre y email obligatorios', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = tutoredCounterpartOf($acme, '66666666Q');
    $link = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $tutored->id]);

    actingLinkUsersActor($acme, ['customers.update']);

    $this->post(route('admin.customers.users.store', $link), [])
        ->assertSessionHasErrors(['name', 'email']);
});

// ── 4.4 Aislamiento: CP de otra sesión / usuario fuera del vínculo ──────

it('R-TEN-05: vínculo de otra sesión responde 404 en ambos circuitos', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $otherTenant = Company::factory()->create(['status' => CompanyStatus::Active]);
    $foreignTutored = tutoredCounterpartOf($otherTenant, '77777777B');
    $foreignCustomer = CustomerProvider::factory()->create([
        'provider_id' => $otherTenant->id,
        'customer_id' => $foreignTutored->id,
    ]);
    $foreignProvider = CustomerProvider::factory()->create([
        'provider_id' => $foreignTutored->id,
        'customer_id' => $otherTenant->id,
    ]);
    // ACME vende a la tutelada ajena: como proveedor (customer_id = tutelada) no es su vínculo.
    $acmeSells = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $foreignTutored->id]);
    $contact = linkContact($foreignTutored, ['email' => 'oculto@ajena.test']);

    actingLinkUsersActor($acme, ['customers.update', 'providers.update']);

    $this->getJson(route('admin.customers.users.table', $foreignCustomer))->assertNotFound();
    $this->post(route('admin.customers.users.store', $foreignCustomer), ['name' => 'X', 'email' => 'x@x.test'])
        ->assertNotFound();
    $this->put(route('admin.customers.users.update', [$foreignCustomer, $contact->id]), ['name' => 'X'])
        ->assertNotFound();
    $this->delete(route('admin.customers.users.destroy', [$foreignCustomer, $contact->id]))->assertNotFound();

    $this->getJson(route('admin.providers.users.table', $foreignProvider->id))->assertNotFound();
    $this->getJson(route('admin.providers.users.table', $acmeSells->id))->assertNotFound();
    $this->post(route('admin.providers.users.store', $foreignProvider->id), ['name' => 'X', 'email' => 'x@x.test'])
        ->assertNotFound();
    $this->delete(route('admin.providers.users.destroy', [$foreignProvider->id, $contact->id]))->assertNotFound();

    expect($foreignTutored->users()->whereKey($contact->id)->exists())->toBeTrue()
        ->and(User::query()->where('email', 'x@x.test')->exists())->toBeFalse();
});

it('usuario no vinculado a la contraparte: update y destroy 404 aunque la tutele la sesión', function () {
    $acme = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = tutoredCounterpartOf($acme, '88888888Y');
    $link = CustomerProvider::factory()->create(['provider_id' => $acme->id, 'customer_id' => $tutored->id]);

    $actor = actingLinkUsersActor($acme, ['customers.update']);
    $outsider = linkContact(Company::factory()->create(['status' => CompanyStatus::Active]), ['name' => 'Fuera']);

    $this->put(route('admin.customers.users.update', [$link, $outsider->id]), ['name' => 'Hack'])
        ->assertNotFound();
    $this->delete(route('admin.customers.users.destroy', [$link, $actor->id]))->assertNotFound();

    expect($outsider->refresh()->name)->toBe('Fuera')
        ->and($actor->companies()->whereKey($acme->id)->exists())->toBeTrue();
});
