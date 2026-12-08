<?php

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Company;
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

it('Index poblaciones sin columna Estado', function () {
    $source = (string) file_get_contents(resource_path('js/Pages/Admin/Towns/Index.tsx'));

    expect($source)->not->toContain("field: 'status'")
        ->and($source)->toContain('icon: Pencil');
});

it('sin countries.* las rutas de poblaciones responden 403', function () {
    $province = Province::factory()->create();
    $town = Town::factory()->create(['province_id' => $province->id]);

    actingWithCompany(User::factory()->create(), $this->company);

    $this->get(route('admin.provinces.towns.index', $province))->assertForbidden();
    $this->getJson(route('admin.provinces.towns.table', $province))->assertForbidden();
    $this->getJson(route('admin.provinces.towns.options', $province))->assertForbidden();
    $this->post(route('admin.provinces.towns.store', $province), ['name' => 'Nueva'])->assertForbidden();
    $this->put(route('admin.towns.update', $town), ['name' => 'X', 'status' => 'active'])->assertForbidden();
    $this->patch(route('admin.towns.status', $town))->assertForbidden();
    $this->delete(route('admin.towns.destroy', $town))->assertForbidden();

    expect(Town::query()->count())->toBe(1);
});

it('poblaciones: listado solo de la provincia padre y CRUD anidado', function () {
    $girona = Province::factory()->create();
    $lleida = Province::factory()->create();
    Town::factory()->create(['province_id' => $girona->id, 'name' => 'Figueres']);
    Town::factory()->create(['province_id' => $lleida->id, 'name' => 'Balaguer']);

    $this->get(route('admin.provinces.towns.index', $girona))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Towns/Index')
            ->where('province.id', $girona->id)
            ->where('country.id', $girona->country_id));

    $names = collect($this->getJson(route('admin.provinces.towns.table', $girona))->assertOk()->json('data'))
        ->pluck('name');

    expect($names->all())->toBe(['Figueres']);

    $this->post(route('admin.provinces.towns.store', $girona), ['name' => 'Olot'])->assertRedirect();

    $olot = Town::query()->where('name', 'Olot')->firstOrFail();

    expect($olot->province_id)->toBe($girona->id)
        ->and($olot->slug)->toBe('olot');

    $this->post(route('admin.provinces.towns.store', $girona), ['name' => 'OLOT'])
        ->assertSessionHasErrors('name');

    $this->put(route('admin.towns.update', $olot), ['name' => 'Olot Vell', 'status' => 'inactive'])
        ->assertRedirect();

    expect($olot->refresh()->name)->toBe('Olot Vell')
        ->and($olot->status)->toBe(GeographyStatus::Inactive);

    $this->patchJson(route('admin.towns.status', $olot))
        ->assertOk()
        ->assertJson(['status' => 'active']);

    $this->delete(route('admin.towns.destroy', $olot))
        ->assertRedirect(route('admin.provinces.towns.index', $girona));

    expect(Town::query()->whereKey($olot->id)->exists())->toBeFalse()
        ->and(Town::withTrashed()->whereKey($olot->id)->exists())->toBeTrue();
});

it('bulk-status y bulk-delete de poblaciones aplican a las seleccionadas de la provincia', function () {
    $province = Province::factory()->create();
    $towns = Town::factory()->count(2)->create(['province_id' => $province->id]);
    $ids = $towns->pluck('id')->all();

    $this->post(route('admin.provinces.towns.bulk-status', $province), [
        'ids' => $ids,
        'status' => 'inactive',
    ])->assertRedirect()->assertSessionHas('success', __('poblaciones_desactivadas', ['count' => 2]));

    expect(Town::query()->whereKey($ids)->pluck('status')->unique()->all())
        ->toBe([GeographyStatus::Inactive]);

    $this->post(route('admin.provinces.towns.bulk-delete', $province), ['ids' => $ids])
        ->assertRedirect()
        ->assertSessionHas('success', __('poblaciones_eliminadas'));

    expect(Town::query()->whereKey($ids)->exists())->toBeFalse()
        ->and(Town::withTrashed()->whereKey($ids)->count())->toBe(2);
});

it('bulk de poblaciones rechaza ids de otra provincia', function () {
    $province = Province::factory()->create();
    $foreign = Town::factory()->create(['province_id' => Province::factory()->create()->id]);

    $this->post(route('admin.provinces.towns.bulk-status', $province), [
        'ids' => [$foreign->id],
        'status' => 'inactive',
    ])->assertSessionHasErrors('ids.0');

    $this->post(route('admin.provinces.towns.bulk-delete', $province), ['ids' => [$foreign->id]])
        ->assertSessionHasErrors('ids.0');

    expect($foreign->refresh()->status)->toBe(GeographyStatus::Active)
        ->and($foreign->trashed())->toBeFalse();
});

it('bulk de poblaciones sin countries.update / countries.delete responde 403', function () {
    $province = Province::factory()->create();
    $town = Town::factory()->create(['province_id' => $province->id]);

    // `settings` es AdminOnly: se aísla el gate de módulo para ejercitar la Policy.
    $this->withoutMiddleware(EnsureModuleIsActive::class);

    $viewer = User::factory()->create();
    setPermissionsTeamId($this->company->id);
    Permission::findOrCreate('settings.access');
    $viewer->givePermissionTo(['settings.access', 'countries.view']);
    actingWithCompany($viewer, $this->company);

    $this->post(route('admin.provinces.towns.bulk-status', $province), [
        'ids' => [$town->id],
        'status' => 'inactive',
    ])->assertForbidden();
    $this->post(route('admin.provinces.towns.bulk-delete', $province), ['ids' => [$town->id]])
        ->assertForbidden();

    expect($town->refresh()->status)->toBe(GeographyStatus::Active)
        ->and($town->trashed())->toBeFalse();
});
