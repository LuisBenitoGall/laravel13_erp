<?php

use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\ModuleLevel;
use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Admin\Models\Role;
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
    $this->counterpart = Company::factory()->create(['status' => CompanyStatus::Active]);
});

/**
 * Miembro de $company con Module `companies` y permisos de Mis clientes / Mis proveedores.
 *
 * @param  list<string>  $permissions
 */
function actingLinkCodesUser(Company $company, array $permissions = [
    'customers.view', 'customers.viewAny', 'customers.create', 'customers.update',
    'providers.view', 'providers.viewAny', 'providers.create', 'providers.update',
]): User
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

function linkBetween(Company $provider, Company $customer, array $attributes = []): CustomerProvider
{
    return CustomerProvider::factory()->create([
        'provider_id' => $provider->id,
        'customer_id' => $customer->id,
        ...$attributes,
    ]);
}

function rawLink(CustomerProvider $link): CustomerProvider
{
    return CustomerProvider::query()->withoutGlobalScope('company')->withTrashed()->findOrFail($link->id);
}

// ── Resolución del código efectivo ──────────────────────────────────────

it('resuelve el código efectivo como código ?? legacy ?? id de la Company del polo', function () {
    $link = linkBetween($this->acme, $this->counterpart);

    expect($link->effectiveCustomerCode())->toBe((string) $this->counterpart->id)
        ->and($link->effectiveProviderCode())->toBe((string) $this->acme->id);

    $link->forceFill(['legacy_customer_code' => '4300012', 'legacy_provider_code' => 'P-9'])->save();

    expect($link->effectiveCustomerCode())->toBe('4300012')
        ->and($link->effectiveProviderCode())->toBe('P-9');

    $link->forceFill([
        'customer_code' => 'CLI-1', 'legacy_customer_code' => null,
        'provider_code' => 'PRV-1', 'legacy_provider_code' => null,
    ])->save();

    expect($link->effectiveCustomerCode())->toBe('CLI-1')
        ->and($link->effectiveProviderCode())->toBe('PRV-1');
});

it('Create no asigna códigos aunque el payload los traiga', function () {
    actingLinkCodesUser($this->acme);

    $this->post(route('admin.customers.store'), [
        'customer_id' => $this->counterpart->id,
        'also_provider' => true,
        'customer_code' => 'CLI-9',
        'legacy_customer_code' => 'L-9',
        'provider_code' => 'PRV-9',
    ])->assertRedirect();

    $rows = CustomerProvider::query()->withoutGlobalScope('company')->get();

    expect($rows)->toHaveCount(2);

    foreach ($rows as $row) {
        expect($row->only([
            'customer_code', 'provider_code', 'legacy_customer_code', 'legacy_provider_code',
            'customer_numbering_pattern_id', 'provider_numbering_pattern_id',
        ]))->each->toBeNull();
    }
});

// ── Mis clientes: lado propio = customer_* ──────────────────────────────

it('Edit de Mis clientes expone códigos efectivos y solo patrones Active de cliente', function () {
    $link = linkBetween($this->acme, $this->counterpart, ['legacy_provider_code' => 'ACME-EN-CLIENTE']);
    $active = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)
        ->create(['name' => 'Clientes', 'segments' => [['type' => 'text', 'value' => 'C'], ['type' => 'digits', 'width' => 3]]]);
    NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)
        ->create(['status' => NumberingPatternStatus::Inactive]);
    NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Provider)->create();
    NumberingPattern::factory()->for($this->acme)->create();
    NumberingPattern::factory()->for($this->counterpart)->ofDocType(NumberingDocType::Customer)->create();

    actingLinkCodesUser($this->acme);

    $this->get(route('admin.customers.edit', $link))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Customers/Edit')
            ->where('codes.customer.effective_code', (string) $this->counterpart->id)
            ->where('codes.customer.emitted', false)
            ->where('codes.provider.legacy_code', 'ACME-EN-CLIENTE')
            ->where('codes.provider.effective_code', 'ACME-EN-CLIENTE')
            ->has('pattern_options', 1)
            ->where('pattern_options.0.value', (string) $active->id)
            ->where('pattern_options.0.label', 'Clientes (C001)'));
});

it('emite el código de cliente con el patrón y permite resetearlo con clear_own_code', function () {
    $link = linkBetween($this->acme, $this->counterpart);
    $pattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)
        ->create(['segments' => [['type' => 'text', 'value' => 'CLI-'], ['type' => 'digits', 'width' => 4]]]);

    actingLinkCodesUser($this->acme);

    $this->put(route('admin.customers.codes.update', $link), [
        'customer_numbering_pattern_id' => $pattern->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawLink($link)->customer_code)->toBe('CLI-0001')
        ->and(rawLink($link)->customer_numbering_pattern_id)->toBe($pattern->id)
        ->and(rawLink($link)->legacy_customer_code)->toBeNull();

    $this->put(route('admin.customers.codes.update', $link), ['customer_code' => 'OTRO'])
        ->assertSessionHasErrors('customer_code');
    $this->put(route('admin.customers.codes.update', $link), ['legacy_customer_code' => 'L-1'])
        ->assertSessionHasErrors('legacy_customer_code');
    $this->put(route('admin.customers.codes.update', $link), ['customer_numbering_pattern_id' => $pattern->id])
        ->assertSessionHasErrors('customer_numbering_pattern_id');

    expect(rawLink($link)->customer_code)->toBe('CLI-0001');

    $this->get(route('admin.customers.edit', $link))
        ->assertInertia(fn (Assert $page) => $page
            ->where('codes.customer.emitted', true)
            ->where('codes.customer.effective_code', 'CLI-0001')
            ->where('pattern_options', []));

    $this->put(route('admin.customers.codes.update', $link), ['clear_own_code' => true])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(rawLink($link)->customer_code)->toBeNull()
        ->and(rawLink($link)->customer_numbering_pattern_id)->toBeNull();

    $this->get(route('admin.customers.edit', $link))
        ->assertInertia(fn (Assert $page) => $page
            ->where('codes.customer.emitted', false)
            ->has('pattern_options', 1));
});

it('los vínculos de una misma emisora consumen el contador del patrón sin colisión', function () {
    $pattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)
        ->create(['segments' => [['type' => 'digits', 'width' => 3]]]);
    $first = linkBetween($this->acme, $this->counterpart);
    $second = linkBetween($this->acme, Company::factory()->create());

    actingLinkCodesUser($this->acme);

    $this->put(route('admin.customers.codes.update', $first), ['customer_numbering_pattern_id' => $pattern->id]);
    $this->put(route('admin.customers.codes.update', $second), ['customer_numbering_pattern_id' => $pattern->id]);

    expect(rawLink($first)->customer_code)->toBe('001')
        ->and(rawLink($second)->customer_code)->toBe('002');
});

it('guarda legacy del lado propio y rechaza código manual suelto; XOR con patrón', function () {
    $link = linkBetween($this->acme, $this->counterpart);
    $pattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)->create();
    actingLinkCodesUser($this->acme);

    $this->put(route('admin.customers.codes.update', $link), ['customer_code' => 'C-1'])
        ->assertSessionHasErrors('customer_code');

    $this->put(route('admin.customers.codes.update', $link), ['legacy_customer_code' => ' 430001 '])
        ->assertSessionHasNoErrors();

    expect(rawLink($link)->legacy_customer_code)->toBe('430001')
        ->and(rawLink($link)->customer_code)->toBeNull();

    $this->get(route('admin.customers.edit', $link))
        ->assertInertia(fn (Assert $page) => $page->where('pattern_options', []));

    $this->put(route('admin.customers.codes.update', $link), [
        'customer_numbering_pattern_id' => $pattern->id,
        'legacy_customer_code' => '430001',
    ])->assertSessionHasErrors('customer_numbering_pattern_id');

    $this->put(route('admin.customers.codes.update', $link), ['legacy_customer_code' => ''])
        ->assertSessionHasNoErrors();

    expect(rawLink($link)->legacy_customer_code)->toBeNull();
});

it('rechaza patrón junto con legacy y patrón inactivo, ajeno a la sesión o de otro doc_type', function () {
    $link = linkBetween($this->acme, $this->counterpart, ['legacy_customer_code' => '430001']);
    $pattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)->create();
    $inactive = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)
        ->create(['status' => NumberingPatternStatus::Inactive]);
    $providerPattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Provider)->create();
    $foreign = NumberingPattern::factory()->for($this->counterpart)->ofDocType(NumberingDocType::Customer)->create();

    actingLinkCodesUser($this->acme);

    $this->put(route('admin.customers.codes.update', $link), ['customer_numbering_pattern_id' => $pattern->id])
        ->assertSessionHasErrors('customer_numbering_pattern_id');

    $this->put(route('admin.customers.codes.update', $link), ['legacy_customer_code' => null])->assertSessionHasNoErrors();

    foreach ([$inactive, $providerPattern, $foreign] as $invalid) {
        $this->put(route('admin.customers.codes.update', $link), [
            'customer_numbering_pattern_id' => $invalid->id,
        ])->assertSessionHasErrors('customer_numbering_pattern_id');
    }

    expect(rawLink($link)->customer_numbering_pattern_id)->toBeNull()
        ->and(rawLink($link)->legacy_customer_code)->toBeNull();
});

it('el legacy y el código emitido de cliente son únicos por proveedora, incluidos vínculos borrados', function () {
    $link = linkBetween($this->acme, $this->counterpart);
    $pattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)
        ->create(['segments' => [['type' => 'text', 'value' => 'CLI-'], ['type' => 'digits', 'width' => 1]]]);
    $trashed = linkBetween($this->acme, Company::factory()->create(), [
        'customer_code' => 'CLI-1',
        'customer_numbering_pattern_id' => $pattern->id,
        'legacy_customer_code' => null,
    ]);
    $trashed->delete();
    linkBetween($this->acme, Company::factory()->create(), ['legacy_customer_code' => '430001']);

    actingLinkCodesUser($this->acme);

    $this->put(route('admin.customers.codes.update', $link), ['legacy_customer_code' => '430001'])
        ->assertSessionHasErrors('legacy_customer_code');

    $this->put(route('admin.customers.codes.update', $link), ['customer_numbering_pattern_id' => $pattern->id])
        ->assertSessionHasErrors('customer_numbering_pattern_id');

    $this->put(route('admin.customers.codes.update', $link), ['legacy_customer_code' => 'L-OK'])
        ->assertSessionHasNoErrors();

    expect(rawLink($link)->legacy_customer_code)->toBe('L-OK');
});

// ── Circuitos separados: la mitad ajena no se muta desde este Edit ───────

it('desde Mis clientes rechaza mutar el lado provider_* (ficha de proveedor)', function () {
    $link = linkBetween($this->acme, $this->counterpart);
    $ownProviderPattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Provider)->create();

    actingLinkCodesUser($this->acme);

    $this->put(route('admin.customers.codes.update', $link), [
        'provider_numbering_pattern_id' => $ownProviderPattern->id,
    ])->assertSessionHasErrors('provider_numbering_pattern_id');

    $this->put(route('admin.customers.codes.update', $link), ['legacy_provider_code' => '400123'])
        ->assertSessionHasErrors('legacy_provider_code');

    $this->put(route('admin.customers.codes.update', $link), ['provider_code' => 'ACME'])
        ->assertSessionHasErrors('provider_code');

    expect(rawLink($link)->legacy_provider_code)->toBeNull()
        ->and(rawLink($link)->provider_code)->toBeNull();
});

// ── Mis proveedores: lado propio = provider_* ───────────────────────────

it('Mis proveedores emite el código de proveedor y rechaza tocar el lado cliente', function () {
    $link = linkBetween($this->counterpart, $this->acme);
    $pattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Provider)
        ->create(['segments' => [['type' => 'text', 'value' => 'PRV-'], ['type' => 'digits', 'width' => 3]]]);
    $customerPattern = NumberingPattern::factory()->for($this->acme)->ofDocType(NumberingDocType::Customer)->create();

    actingLinkCodesUser($this->acme);

    $this->get(route('admin.providers.edit', $link->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Providers/Edit')
            ->where('codes.provider.effective_code', (string) $this->counterpart->id)
            ->where('pattern_options.0.value', (string) $pattern->id)
            ->has('pattern_options', 1));

    $this->put(route('admin.providers.codes.update', $link->id), [
        'customer_numbering_pattern_id' => $customerPattern->id,
    ])->assertSessionHasErrors('customer_numbering_pattern_id');

    $this->put(route('admin.providers.codes.update', $link->id), [
        'legacy_customer_code' => '4300099',
    ])->assertSessionHasErrors('legacy_customer_code');

    $this->put(route('admin.providers.codes.update', $link->id), [
        'provider_numbering_pattern_id' => $pattern->id,
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(rawLink($link)->provider_code)->toBe('PRV-001')
        ->and(rawLink($link)->provider_numbering_pattern_id)->toBe($pattern->id)
        ->and(rawLink($link)->legacy_customer_code)->toBeNull()
        ->and(rawLink($link)->customer_numbering_pattern_id)->toBeNull();

    $this->put(route('admin.providers.codes.update', $link->id), ['provider_code' => 'X'])
        ->assertSessionHasErrors('provider_code');
});

it('el legacy de proveedor es único por cliente', function () {
    $link = linkBetween($this->counterpart, $this->acme);
    linkBetween(Company::factory()->create(), $this->acme, ['legacy_provider_code' => 'P-1']);

    actingLinkCodesUser($this->acme);

    $this->put(route('admin.providers.codes.update', $link->id), ['legacy_provider_code' => 'P-1'])
        ->assertSessionHasErrors('legacy_provider_code');

    expect(rawLink($link)->legacy_provider_code)->toBeNull();
});

// ── Autorización y perímetro (R-TEN-05) ─────────────────────────────────

it('exige customers.update en Mis clientes y providers.update en Mis proveedores', function () {
    $customerLink = linkBetween($this->acme, $this->counterpart);
    $providerLink = linkBetween($this->counterpart, $this->acme);

    actingLinkCodesUser($this->acme, ['customers.view', 'customers.viewAny', 'providers.view', 'providers.viewAny']);

    $this->put(route('admin.customers.codes.update', $customerLink), ['legacy_customer_code' => 'C-1'])->assertForbidden();
    $this->put(route('admin.providers.codes.update', $providerLink->id), ['legacy_provider_code' => 'P-1'])->assertForbidden();

    expect(rawLink($customerLink)->legacy_customer_code)->toBeNull()
        ->and(rawLink($providerLink)->legacy_provider_code)->toBeNull();
});

it('no permite tocar códigos de vínculos de otra Company (R-TEN-05)', function () {
    $other = Company::factory()->create(['status' => CompanyStatus::Active]);
    $foreignAsProvider = linkBetween($other, $this->counterpart);
    $foreignAsCustomer = linkBetween($this->counterpart, $other);

    actingLinkCodesUser($this->acme);

    $this->put(route('admin.customers.codes.update', $foreignAsProvider), ['legacy_customer_code' => 'C-1'])->assertNotFound();
    $this->put(route('admin.providers.codes.update', $foreignAsCustomer->id), ['legacy_provider_code' => 'P-1'])->assertNotFound();
    $this->put(route('admin.providers.codes.update', $foreignAsProvider->id), ['legacy_provider_code' => 'P-1'])->assertNotFound();

    expect(rawLink($foreignAsProvider)->legacy_customer_code)->toBeNull()
        ->and(rawLink($foreignAsCustomer)->legacy_provider_code)->toBeNull()
        ->and(rawLink($foreignAsProvider)->legacy_provider_code)->toBeNull();
});
