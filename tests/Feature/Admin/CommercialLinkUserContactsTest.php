<?php

use App\Domains\Admin\Actions\CreateTutoredCompany;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\PhoneType;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\Role;
use App\Models\Phone;
use App\Models\User;
use App\Models\UserEmail;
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
function actingLinkContactsActor(Company $company, array $permissions): User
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

function tutoredForContacts(Company $tutor, string $nif): Company
{
    return app(CreateTutoredCompany::class)->handle(['name' => "Tut {$nif}", 'nif' => $nif], $tutor);
}

function attachContact(Company $company, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $company->users()->attach($user->id, ['position' => 'Contacto']);

    return $user;
}

it('tutora show/store/destroy email y phone del contacto tutelado', function () {
    $tutored = tutoredForContacts($this->acme, 'B90111111');
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $contact = attachContact($tutored, [
        'name' => 'Ana',
        'email' => 'ana@tutelada.test',
    ]);

    actingLinkContactsActor($this->acme, ['customers.update']);

    $this->getJson(route('admin.customers.users.show', [$link, $contact->id]))
        ->assertOk()
        ->assertJsonPath('email', 'ana@tutelada.test')
        ->assertJsonPath('emails', [])
        ->assertJsonPath('phones', []);

    $this->post(route('admin.customers.users.emails.store', [$link, $contact->id]), [
        'email' => 'extra@tutelada.test',
        'description' => 'Facturación',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $email = UserEmail::query()->where('email', 'extra@tutelada.test')->firstOrFail();
    expect($email->user_id)->toBe($contact->id);

    $this->post(route('admin.customers.users.emails.store', [$link, $contact->id]), [
        'email' => 'ana@tutelada.test',
    ])->assertSessionHasErrors('email');

    $this->post(route('admin.customers.users.phones.store', [$link, $contact->id]), [
        'e164' => '+34600111222',
        'type' => PhoneType::Mobile->value,
        'is_primary' => true,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $phone = Phone::query()
        ->where('phoneable_id', $contact->id)
        ->where('e164', '+34600111222')
        ->firstOrFail();
    expect($phone->is_primary)->toBeTrue();

    $this->getJson(route('admin.customers.users.show', [$link, $contact->id]))
        ->assertOk()
        ->assertJsonPath('emails.0.email', 'extra@tutelada.test')
        ->assertJsonPath('phones.0.e164', '+34600111222');

    $this->put(route('admin.customers.users.phones.update', [$link, $contact->id, $phone->id]), [
        'e164' => '+34600111223',
        'type' => PhoneType::Landline->value,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $phone->refresh();
    expect($phone->e164)->toBe('+34600111223')
        ->and($phone->getRawOriginal('type'))->toBe(PhoneType::Landline->value);

    // Restaurar primario tras update (Action defaulta is_primary a false si no viene).
    $this->post(route('admin.customers.users.phones.mark-primary', [$link, $contact->id, $phone->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();
    expect($phone->fresh()->is_primary)->toBeTrue();

    $this->post(route('admin.customers.users.phones.store', [$link, $contact->id]), [
        'e164' => '+34600999888',
        'type' => PhoneType::Mobile->value,
        'is_primary' => false,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $secondPhone = Phone::query()
        ->where('phoneable_id', $contact->id)
        ->where('e164', '+34600999888')
        ->firstOrFail();

    $this->post(route('admin.customers.users.phones.mark-primary', [$link, $contact->id, $secondPhone->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($secondPhone->fresh()->is_primary)->toBeTrue()
        ->and($phone->fresh()->is_primary)->toBeFalse();

    $this->delete(route('admin.customers.users.emails.destroy', [$link, $contact->id, $email->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(UserEmail::query()->whereKey($email->id)->exists())->toBeFalse();

    $this->delete(route('admin.customers.users.phones.destroy', [$link, $contact->id, $secondPhone->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->delete(route('admin.customers.users.phones.destroy', [$link, $contact->id, $phone->id]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Phone::query()->whereKey($phone->id)->exists())->toBeFalse()
        ->and(Phone::query()->whereKey($secondPhone->id)->exists())->toBeFalse();

    $stranger = User::factory()->create();
    $this->getJson(route('admin.customers.users.show', [$link, $stranger->id]))->assertNotFound();
});

it('providers: tutora show + store email simétrico', function () {
    $tutored = tutoredForContacts($this->acme, 'B90333333');
    $link = CustomerProvider::factory()->create([
        'customer_id' => $this->acme->id,
        'provider_id' => $tutored->id,
    ]);
    $contact = attachContact($tutored, [
        'name' => 'Luis',
        'email' => 'luis@proveedor.test',
    ]);

    actingLinkContactsActor($this->acme, ['providers.update']);

    $this->getJson(route('admin.providers.users.show', [$link->id, $contact->id]))
        ->assertOk()
        ->assertJsonPath('email', 'luis@proveedor.test')
        ->assertJsonPath('emails', [])
        ->assertJsonPath('phones', []);

    $this->post(route('admin.providers.users.emails.store', [$link->id, $contact->id]), [
        'email' => 'extra@proveedor.test',
        'description' => 'Pedidos',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(UserEmail::query()->where('email', 'extra@proveedor.test')->value('user_id'))
        ->toBe($contact->id);
});

it('no tutora y cuenta propia: 403 en mutaciones; User sin pivote 404', function () {
    $otherTutor = Company::factory()->create(['status' => CompanyStatus::Active]);
    $tutored = tutoredForContacts($otherTutor, 'B90222222');
    $link = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $tutored->id,
    ]);
    $contact = attachContact($tutored, ['email' => 'ajeno@tutelada.test']);
    $email = UserEmail::factory()->create(['user_id' => $contact->id, 'email' => 'x@tutelada.test']);
    $phone = Phone::factory()->create([
        'phoneable_type' => $contact->getMorphClass(),
        'phoneable_id' => $contact->id,
    ]);

    actingLinkContactsActor($this->acme, ['customers.update']);

    $this->getJson(route('admin.customers.users.show', [$link, $contact->id]))->assertForbidden();

    $this->post(route('admin.customers.users.emails.store', [$link, $contact->id]), [
        'email' => 'no@tutelada.test',
    ])->assertForbidden();

    $this->delete(route('admin.customers.users.emails.destroy', [$link, $contact->id, $email->id]))
        ->assertForbidden();

    $this->post(route('admin.customers.users.phones.store', [$link, $contact->id]), [
        'e164' => '+34600999888',
        'type' => PhoneType::Mobile->value,
    ])->assertForbidden();

    $this->put(route('admin.customers.users.phones.update', [$link, $contact->id, $phone->id]), [
        'e164' => '+34600999887',
        'type' => PhoneType::Mobile->value,
    ])->assertForbidden();

    $this->delete(route('admin.customers.users.phones.destroy', [$link, $contact->id, $phone->id]))
        ->assertForbidden();

    $ownAccount = Company::factory()->create(['status' => CompanyStatus::Active]);
    $ownLink = CustomerProvider::factory()->create([
        'provider_id' => $this->acme->id,
        'customer_id' => $ownAccount->id,
    ]);
    $ownContact = attachContact($ownAccount, ['email' => 'propia@cuenta.test']);

    $this->post(route('admin.customers.users.emails.store', [$ownLink, $ownContact->id]), [
        'email' => 'extra@cuenta.test',
    ])->assertForbidden();
});
