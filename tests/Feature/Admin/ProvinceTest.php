<?php

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Country;
use App\Domains\Admin\Models\Province;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Town;
use App\Http\Middleware\EnsureModuleIsActive;
use App\Models\User;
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

it('Index provincias sin columna Estado y drill MapPin distinto de Pencil', function () {
    $source = (string) file_get_contents(resource_path('js/Pages/Admin/Provinces/Index.tsx'));

    expect($source)->not->toContain("field: 'status'")
        ->and($source)->toContain('icon: MapPin')
        ->and($source)->toContain('icon: Pencil')
        ->and($source)->not->toContain('ListTree');
});

it('sin countries.* las rutas de provincias responden 403', function () {
    $country = Country::factory()->create();
    $province = Province::factory()->create(['country_id' => $country->id]);

    actingWithCompany(User::factory()->create(), $this->company);

    $this->get(route('admin.countries.provinces.index', $country))->assertForbidden();
    $this->getJson(route('admin.countries.provinces.table', $country))->assertForbidden();
    $this->getJson(route('admin.countries.provinces.options', $country))->assertForbidden();
    $this->post(route('admin.countries.provinces.store', $country), ['name' => 'Nueva'])->assertForbidden();
    $this->put(route('admin.provinces.update', $province), ['name' => 'X', 'status' => 'active'])->assertForbidden();
    $this->patch(route('admin.provinces.status', $province))->assertForbidden();
    $this->delete(route('admin.provinces.destroy', $province))->assertForbidden();

    expect(Province::query()->count())->toBe(1);
});

it('provincias: listado solo del país padre, CRUD anidado y unicidad por país', function () {
    $spain = Country::factory()->create();
    $france = Country::factory()->create();
    Province::factory()->create(['country_id' => $spain->id, 'name' => 'Girona']);
    Province::factory()->create(['country_id' => $france->id, 'name' => 'Paris']);

    $this->get(route('admin.countries.provinces.index', $spain))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Provinces/Index')
            ->where('country.id', $spain->id));

    $names = collect($this->getJson(route('admin.countries.provinces.table', $spain))->assertOk()->json('data'))
        ->pluck('name');

    expect($names->all())->toBe(['Girona']);

    $this->post(route('admin.countries.provinces.store', $spain), ['name' => 'Lleida'])->assertRedirect();

    $lleida = Province::query()->where('name', 'Lleida')->firstOrFail();

    expect($lleida->country_id)->toBe($spain->id)
        ->and($lleida->slug)->toBe('lleida')
        ->and($lleida->status)->toBe(GeographyStatus::Active);

    $this->post(route('admin.countries.provinces.store', $spain), ['name' => 'lleida'])
        ->assertSessionHasErrors('name');

    // Mismo nombre en otro país: permitido.
    $this->post(route('admin.countries.provinces.store', $france), ['name' => 'Lleida'])->assertRedirect();

    $this->put(route('admin.provinces.update', $lleida), ['name' => 'Lérida', 'status' => 'inactive'])
        ->assertRedirect();

    expect($lleida->refresh()->name)->toBe('Lérida')
        ->and($lleida->country_id)->toBe($spain->id)
        ->and($lleida->status)->toBe(GeographyStatus::Inactive);

    $this->patchJson(route('admin.provinces.status', $lleida))
        ->assertOk()
        ->assertJson(['status' => 'active']);

    $this->delete(route('admin.provinces.destroy', $lleida))
        ->assertRedirect(route('admin.countries.provinces.index', $spain));

    expect(Province::query()->whereKey($lleida->id)->exists())->toBeFalse();
});

it('bulk-status de provincias aplica a las seleccionadas del país padre', function () {
    $country = Country::factory()->create();
    $provinces = Province::factory()->count(2)->create(['country_id' => $country->id]);
    Town::factory()->create(['province_id' => $provinces[0]->id]);

    $this->post(route('admin.countries.provinces.bulk-status', $country), [
        'ids' => $provinces->pluck('id')->all(),
        'status' => 'inactive',
    ])->assertRedirect()->assertSessionHas('success', __('provincias_desactivadas', ['count' => 2]));

    expect(Province::query()->whereKey($provinces->pluck('id'))->pluck('status')->unique()->all())
        ->toBe([GeographyStatus::Inactive]);
});

it('bulk de provincias rechaza ids de otro país', function () {
    $country = Country::factory()->create();
    $foreign = Province::factory()->create(['country_id' => Country::factory()->create()->id]);

    $this->post(route('admin.countries.provinces.bulk-status', $country), [
        'ids' => [$foreign->id],
        'status' => 'inactive',
    ])->assertSessionHasErrors('ids.0');

    $this->post(route('admin.countries.provinces.bulk-delete', $country), ['ids' => [$foreign->id]])
        ->assertSessionHasErrors('ids.0');

    expect($foreign->refresh()->status)->toBe(GeographyStatus::Active)
        ->and($foreign->trashed())->toBeFalse();
});

it('bulk-delete de provincias borra todas o ninguna según poblaciones', function () {
    $country = Country::factory()->create();
    $deletable = Province::factory()->create(['country_id' => $country->id, 'name' => 'Aprov']);
    $blocked = Province::factory()->create(['country_id' => $country->id, 'name' => 'Zprov']);
    $town = Town::factory()->create(['province_id' => $blocked->id]);
    $ids = [$deletable->id, $blocked->id];

    $this->post(route('admin.countries.provinces.bulk-delete', $country), ['ids' => $ids])
        ->assertSessionHasErrors([
            'ids' => __('eliminacion_masiva_bloqueada', [
                'name' => 'Zprov',
                'reason' => __('provincia_con_poblaciones'),
            ]),
        ]);

    expect(Province::query()->whereKey($ids)->count())->toBe(2);

    $town->delete();

    $this->post(route('admin.countries.provinces.bulk-delete', $country), ['ids' => $ids])
        ->assertRedirect()
        ->assertSessionHas('success', __('provincias_eliminadas'));

    expect(Province::query()->whereKey($ids)->exists())->toBeFalse()
        ->and(Province::withTrashed()->whereKey($ids)->count())->toBe(2);
});

it('bulk de provincias sin countries.update / countries.delete responde 403', function () {
    $country = Country::factory()->create();
    $province = Province::factory()->create(['country_id' => $country->id]);

    // `settings` es AdminOnly: se aísla el gate de módulo para ejercitar la Policy.
    $this->withoutMiddleware(EnsureModuleIsActive::class);

    $viewer = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('settings.access');
    $viewer->givePermissionTo(['settings.access', 'countries.view']);
    actingWithCompany($viewer, $this->company);

    $this->post(route('admin.countries.provinces.bulk-status', $country), [
        'ids' => [$province->id],
        'status' => 'inactive',
    ])->assertForbidden();
    $this->post(route('admin.countries.provinces.bulk-delete', $country), ['ids' => [$province->id]])
        ->assertForbidden();

    expect($province->refresh()->status)->toBe(GeographyStatus::Active)
        ->and($province->trashed())->toBeFalse();
});

it('provincia con poblaciones no se puede borrar', function () {
    $province = Province::factory()->create();
    $town = Town::factory()->create(['province_id' => $province->id]);

    $this->delete(route('admin.provinces.destroy', $province))
        ->assertSessionHasErrors('province');

    expect(Province::query()->whereKey($province->id)->exists())->toBeTrue();

    $town->delete();

    $this->delete(route('admin.provinces.destroy', $province))->assertRedirect();

    expect(Province::query()->whereKey($province->id)->exists())->toBeFalse();
});
