<?php

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Country;
use App\Domains\Admin\Models\Province;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\VatType;
use App\Http\Middleware\EnsureModuleIsActive;
use App\Models\User;
use App\Support\Table\TableRequest;
use Database\Seeders\AdminCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);

    $this->seed(AdminCatalogSeeder::class);

    $this->company = Company::factory()->create();
    enableModuleForCompany($this->company, 'settings');

    $this->user = User::factory()->create();
    Role::findOrCreate('Super Admin');
    $this->user->assignRole('Super Admin');
    actingWithCompany($this->user, $this->company);
});

it('Super Admin abre Index de países', function () {
    $this->get(route('admin.countries.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/Countries/Index'));
});

it('Index países sin columna Estado y drill Map distinto de Pencil', function () {
    $source = (string) file_get_contents(resource_path('js/Pages/Admin/Countries/Index.tsx'));

    expect($source)->not->toContain("field: 'status'")
        ->and($source)->toContain('icon: Map')
        ->and($source)->toContain('icon: Pencil')
        ->and($source)->not->toContain('ListTree');
});

it('sin countries.* las rutas de países responden 403', function () {
    $country = Country::factory()->create();

    actingWithCompany(User::factory()->create(), $this->company);

    $this->get(route('admin.countries.index'))->assertForbidden();
    $this->getJson(route('admin.countries.table'))->assertForbidden();
    $this->post(route('admin.countries.store'), ['name' => 'Nuevo'])->assertForbidden();
    $this->put(route('admin.countries.update', $country), ['name' => 'X', 'status' => 'active'])->assertForbidden();
    $this->patch(route('admin.countries.status', $country))->assertForbidden();
    $this->delete(route('admin.countries.destroy', $country))->assertForbidden();

    expect(Country::query()->count())->toBe(1);
});

it('usuario con countries.view abre el Index', function () {
    $user = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('settings.access');
    $user->givePermissionTo(['settings.access', 'countries.view']);
    actingWithCompany($user, $this->company);

    // `settings` es AdminOnly: se aísla el gate de módulo para ejercitar la Policy.
    $this->withoutMiddleware(EnsureModuleIsActive::class);

    $this->get(route('admin.countries.index'))->assertOk();
});

it('crea, actualiza y valida unicidad de nombre de país', function () {
    $this->post(route('admin.countries.store'), [
        'name' => 'Narnia',
        'code' => '999',
        'alfa2' => 'NA',
        'alfa3' => 'NAR',
    ])->assertRedirect();

    $country = Country::query()->where('name', 'Narnia')->firstOrFail();

    expect($country->slug)->toBe('narnia')
        ->and($country->status)->toBe(GeographyStatus::Active)
        ->and($country->alfa2)->toBe('NA');

    $this->post(route('admin.countries.store'), ['name' => 'narnia'])
        ->assertSessionHasErrors('name');

    $other = Country::factory()->create(['name' => 'Otro']);

    $this->put(route('admin.countries.update', $other), ['name' => 'NARNIA', 'status' => 'active'])
        ->assertSessionHasErrors('name');

    $this->put(route('admin.countries.update', $country), [
        'name' => 'Narnia Libre',
        'code' => '998',
        'alfa2' => 'NL',
        'alfa3' => 'NLI',
        'status' => 'inactive',
    ])->assertRedirect();

    $country->refresh();

    expect($country->name)->toBe('Narnia Libre')
        ->and($country->slug)->toBe('narnia')
        ->and($country->status)->toBe(GeographyStatus::Inactive);

    $this->post(route('admin.countries.store'), ['name' => 'Mal', 'alfa2' => 'ABC'])
        ->assertSessionHasErrors('alfa2');
});

it('toggle status alterna Active/Inactive y acepta status explícito', function () {
    $country = Country::factory()->create();

    $this->patchJson(route('admin.countries.status', $country))
        ->assertOk()
        ->assertJson(['status' => 'inactive']);

    $this->patchJson(route('admin.countries.status', $country))
        ->assertOk()
        ->assertJson(['status' => 'active']);

    $this->patchJson(route('admin.countries.status', $country), ['status' => 'inactive'])
        ->assertOk()
        ->assertJson(['status' => 'inactive']);

    expect($country->refresh()->status)->toBe(GeographyStatus::Inactive);
});

it('borra país sin hijos (soft delete) y bloquea si tiene provincias', function () {
    $blocked = Country::factory()->create();
    $child = Province::factory()->create(['country_id' => $blocked->id]);

    $this->delete(route('admin.countries.destroy', $blocked))
        ->assertSessionHasErrors('country');

    expect(Country::query()->whereKey($blocked->id)->exists())->toBeTrue();

    $child->delete();

    $this->delete(route('admin.countries.destroy', $blocked))
        ->assertRedirect(route('admin.countries.index'));

    expect(Country::query()->whereKey($blocked->id)->exists())->toBeFalse()
        ->and(Country::withTrashed()->whereKey($blocked->id)->exists())->toBeTrue();
});

it('bulk-status aplica el status a todos los países seleccionados', function () {
    $selected = Country::factory()->count(2)->create();
    $other = Country::factory()->create();
    Province::factory()->create(['country_id' => $selected[0]->id]);

    $this->post(route('admin.countries.bulk-status'), [
        'ids' => $selected->pluck('id')->all(),
        'status' => 'inactive',
    ])->assertRedirect()->assertSessionHas('success', __('paises_desactivados', ['count' => 2]));

    expect(Country::query()->whereKey($selected->pluck('id'))->pluck('status')->unique()->all())
        ->toBe([GeographyStatus::Inactive])
        ->and($other->refresh()->status)->toBe(GeographyStatus::Active);
});

it('bulk-status de países desactiva solo el subconjunto enviado y el table JSON lo refleja', function () {
    $countries = Country::factory()->count(8)->create(['status' => GeographyStatus::Active]);
    $selected = $countries->take(3);
    $untouched = $countries->slice(3);

    $this->post(route('admin.countries.bulk-status'), [
        'ids' => $selected->pluck('id')->all(),
        'status' => 'inactive',
    ])->assertRedirect()->assertSessionHas('success', __('paises_desactivados', ['count' => 3]));

    foreach ($selected as $country) {
        expect($country->refresh()->status)->toBe(GeographyStatus::Inactive);
    }

    foreach ($untouched as $country) {
        expect($country->refresh()->status)->toBe(GeographyStatus::Active);
    }

    $rows = collect($this->getJson(route('admin.countries.table', [
        'size' => 50,
        'filter' => [['field' => 'status', 'type' => '=', 'value' => 'inactive']],
    ]))->assertOk()->json('data'));

    $inactiveIds = collect($rows)->pluck('id');
    foreach ($selected as $country) {
        expect($inactiveIds)->toContain($country->id);
        expect(collect($rows)->firstWhere('id', $country->id)['status'])->toBe('inactive');
    }
});

it('table ids_only devuelve todos los ids de la consulta filtrada', function () {
    foreach (range(1, 3) as $n) {
        Country::factory()->create(['name' => "Zzland A{$n}"]);
    }
    Country::factory()->create(['name' => 'Otra']);
    foreach (range(1, 2) as $n) {
        Country::factory()->create(['name' => "Zzland B{$n}"]);
    }

    $payload = $this->getJson(route('admin.countries.table', [
        'ids_only' => 1,
        'filter' => [['field' => 'search', 'type' => 'like', 'value' => 'Zzland']],
    ]))->assertOk()->json();

    $expected = Country::query()
        ->where('name', 'like', '%Zzland%')
        ->pluck('id')
        ->sort()
        ->values()
        ->all();

    expect($payload['total'])->toBe(5)
        ->and($payload['ids'])->toHaveCount(5)
        ->and(collect($payload['ids'])->sort()->values()->all())->toEqual($expected);

    // Cap alineado con export: el bulk admite hasta EXPORT_MAX_ROWS ids.
    expect(TableRequest::EXPORT_MAX_ROWS)->toBeGreaterThan(100);
});

it('bulk-status desactiva más de una página de ids (select-all consulta)', function () {
    $countries = Country::factory()->count(30)->create(['status' => GeographyStatus::Active]);
    $ids = $countries->pluck('id')->all();

    $this->post(route('admin.countries.bulk-status'), [
        'ids' => $ids,
        'status' => 'inactive',
    ])->assertRedirect()->assertSessionHas('success', __('paises_desactivados', ['count' => 30]));

    expect(Country::query()->whereKey($ids)->where('status', GeographyStatus::Inactive)->count())->toBe(30);
});

it('bulk-delete soft-deletea todos los países si todos son borrables', function () {
    $countries = Country::factory()->count(2)->create();

    $this->post(route('admin.countries.bulk-delete'), ['ids' => $countries->pluck('id')->all()])
        ->assertRedirect()
        ->assertSessionHas('success', __('paises_eliminados'));

    expect(Country::query()->whereKey($countries->pluck('id'))->exists())->toBeFalse()
        ->and(Country::withTrashed()->whereKey($countries->pluck('id'))->count())->toBe(2);
});

it('bulk-delete de países es todo o nada si alguno tiene provincias', function () {
    $deletable = Country::factory()->create(['name' => 'Aaland']);
    $blocked = Country::factory()->create(['name' => 'Zzland']);
    Province::factory()->create(['country_id' => $blocked->id]);

    $this->post(route('admin.countries.bulk-delete'), ['ids' => [$deletable->id, $blocked->id]])
        ->assertSessionHasErrors([
            'ids' => __('eliminacion_masiva_bloqueada', [
                'name' => 'Zzland',
                'reason' => __('pais_con_provincias'),
            ]),
        ]);

    expect(Country::query()->whereKey([$deletable->id, $blocked->id])->count())->toBe(2);
});

it('bulk-delete de países es todo o nada si alguno tiene tipos de IVA', function () {
    $deletable = Country::factory()->create(['name' => 'Aaland']);
    $blocked = Country::factory()->create(['name' => 'Zzland']);
    VatType::factory()->create(['country_id' => $blocked->id]);

    $this->post(route('admin.countries.bulk-delete'), ['ids' => [$deletable->id, $blocked->id]])
        ->assertSessionHasErrors([
            'ids' => __('eliminacion_masiva_bloqueada', [
                'name' => 'Zzland',
                'reason' => __('pais_con_tipos_iva'),
            ]),
        ]);

    expect(Country::query()->whereKey([$deletable->id, $blocked->id])->count())->toBe(2);
});

it('bulk de países rechaza ids ya eliminados', function () {
    $trashed = Country::factory()->create();
    $trashed->delete();

    $this->post(route('admin.countries.bulk-delete'), ['ids' => [$trashed->id]])
        ->assertSessionHasErrors('ids.0');
});

it('bulk de países exige countries.update para status y countries.delete para borrar', function () {
    $countries = Country::factory()->count(2)->create();
    $ids = $countries->pluck('id')->all();

    // `settings` es AdminOnly: se aísla el gate de módulo para ejercitar la Policy.
    $this->withoutMiddleware(EnsureModuleIsActive::class);

    $editor = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('settings.access');
    $editor->givePermissionTo(['settings.access', 'countries.view']);
    actingWithCompany($editor, $this->company);

    $this->post(route('admin.countries.bulk-status'), ['ids' => $ids, 'status' => 'inactive'])
        ->assertForbidden();

    $editor->givePermissionTo('countries.update');

    $this->post(route('admin.countries.bulk-status'), ['ids' => $ids, 'status' => 'inactive'])
        ->assertRedirect();
    $this->post(route('admin.countries.bulk-delete'), ['ids' => $ids])->assertForbidden();

    expect(Country::query()->whereKey($ids)->count())->toBe(2);
});

it('table de países filtra por search y expone provinces_count', function () {
    $country = Country::factory()->create(['name' => 'Zzland']);
    Province::factory()->count(2)->create(['country_id' => $country->id]);
    Country::factory()->create(['name' => 'Otra']);

    $rows = collect($this->getJson(route('admin.countries.table', [
        'filter' => [['field' => 'search', 'type' => 'like', 'value' => 'Zzl']],
    ]))->assertOk()->json('data'));

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['provinces_count'])->toBe(2);
});
