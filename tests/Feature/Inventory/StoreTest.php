<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Town;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Enums\StoreType;
use App\Domains\Inventory\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone rutas stocks.stores.* bajo /admin', function () {
    expect(Route::has('stocks.stores.index'))->toBeTrue()
        ->and(Route::has('stocks.stores.table'))->toBeTrue()
        ->and(Route::has('stocks.stores.create'))->toBeTrue()
        ->and(Route::has('stocks.stores.store'))->toBeTrue()
        ->and(Route::has('stocks.stores.edit'))->toBeTrue()
        ->and(Route::has('stocks.stores.update'))->toBeTrue()
        ->and(Route::has('stocks.stores.status'))->toBeTrue()
        ->and(Route::has('stocks.stores.featured'))->toBeTrue()
        ->and(Route::has('stocks.stores.destroy'))->toBeTrue()
        ->and(route('stocks.stores.index', absolute: false))->toBe('/admin/stocks/stores');
});

it('CRUD de almacenes: slug auto; Active; no featured; update no toca slug; soft delete; auditoría', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);

    $this->post(route('stocks.stores.store'), [
        'name' => 'Nave norte',
        'type' => StoreType::Regular->value,
    ])->assertRedirect();

    $store = Store::query()->where('name', 'Nave norte')->firstOrFail();

    expect($store->company_id)->toBe($company->id)
        ->and($store->slug)->toBe('nave-norte')
        ->and($store->type)->toBe(StoreType::Regular)
        ->and($store->status)->toBe(StoreStatus::Active)
        ->and($store->featured)->toBeFalse()
        ->and($store->has_map)->toBeFalse()
        ->and($store->created_by)->toBe($user->id)
        ->and($store->updated_by)->toBe($user->id);

    $originalSlug = $store->slug;

    $this->put(route('stocks.stores.update', $store), [
        'name' => 'Nave norte plus',
        'type' => StoreType::Regular->value,
        'status' => StoreStatus::Active->value,
        'slug' => 'hacked-slug',
    ])->assertRedirect()
        ->assertSessionHasErrors(['slug']);

    expect($store->fresh()->slug)->toBe($originalSlug)
        ->and($store->fresh()->name)->toBe('Nave norte');

    $this->put(route('stocks.stores.update', $store), [
        'name' => 'Nave norte plus',
        'type' => StoreType::Incident->value,
        'status' => StoreStatus::Inactive->value,
    ])->assertRedirect();

    $store->refresh();

    expect($store->name)->toBe('Nave norte plus')
        ->and($store->slug)->toBe($originalSlug)
        ->and($store->type)->toBe(StoreType::Incident)
        ->and($store->status)->toBe(StoreStatus::Inactive)
        ->and($store->updated_by)->toBe($user->id);

    $this->get(route('stocks.stores.table'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Nave norte plus');

    $this->get(route('stocks.stores.edit', $store))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Stores/Edit')
            ->where('store.slug', $originalSlug)
            ->where('store.status', 'inactive')
            ->where('store.has_map', false));

    $this->delete(route('stocks.stores.destroy', $store))
        ->assertRedirect(route('stocks.stores.index'));

    expect(Store::query()->whereKey($store->id)->exists())->toBeFalse()
        ->and(Store::withTrashed()->whereKey($store->id)->exists())->toBeTrue()
        ->and(Store::withTrashed()->whereKey($store->id)->value('updated_by'))->toBe($user->id);
});

it('el alta HTTP no acepta has_map y deja el mapa apagado', function () {
    actingStoresUser(Company::factory()->create());

    $this->from(route('stocks.stores.create'))
        ->post(route('stocks.stores.store'), [
            'name' => 'Nave con mapa',
            'type' => StoreType::Regular->value,
            'has_map' => true,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['has_map']);

    expect(Store::query()->where('name', 'Nave con mapa')->exists())->toBeFalse();
});

it('el PUT de almacén no acepta has_map y deja el mapa apagado', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $store = Store::factory()->create([
        'company_id' => $company->id,
        'name' => 'Nave edit',
        'type' => StoreType::Regular,
        'status' => StoreStatus::Active,
        'has_map' => false,
    ]);

    $this->from(route('stocks.stores.edit', $store))
        ->put(route('stocks.stores.update', $store), [
            'name' => 'Nave edit plus',
            'type' => StoreType::Incident->value,
            'status' => StoreStatus::Inactive->value,
            'has_map' => true,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['has_map']);

    $store->refresh();

    expect($store->has_map)->toBeFalse()
        ->and($store->name)->toBe('Nave edit')
        ->and($store->type)->toBe(StoreType::Regular)
        ->and($store->status)->toBe(StoreStatus::Active);
});

it('Index y Create renderizan páginas Inertia de Stores', function () {
    actingStoresUser(Company::factory()->create());

    $this->get(route('stocks.stores.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Stores/Index')
            ->where('can.create', true)
            ->where('can.update', true)
            ->where('can.delete', true));

    $this->get(route('stocks.stores.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Inventory/Stores/Create'));
});

it('Index marca principal con estrella y Edit no muestra slug en el resumen', function () {
    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Index.tsx'));
    $edit = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Edit.tsx'));
    $form = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreForm.tsx'));

    expect($index)->toContain('icon: Star')
        ->and($index)->toContain("labelKey: row.featured ? 'quitar_principal' : 'marcar_principal'")
        ->and($index)->not->toContain("id: 'toggle-featured'")
        ->and($index)->toContain('ctx.updateRow')
        ->and($index)->toContain('deleteJson')
        ->and($index)->toContain('ctx.removeRow')
        ->and($index)->not->toContain('router.delete')
        ->and($index)->not->toContain('setTableKey')
        ->and($index)->toContain('can?.update ?? false')
        ->and($index)->toContain('can?.delete ?? false')
        ->and($index)->toContain('can?.create ?? false')
        ->and($edit)->toContain('RecordSummary')
        ->and($edit)->not->toContain("labelKey: 'slug'")
        ->and($form)->not->toContain("t('slug')")
        ->and($form)->not->toContain('store-slug')
        ->and($form)->toContain('fieldKey="width_m"')
        ->and($form)->toContain('fieldKey="height_m"')
        ->and($index)->not->toContain('has_map')
        ->and($edit)->toContain('RecordEditLayout')
        ->and($edit)->toContain("labelKey: 'zonas'")
        ->and($edit)->toContain("labelKey: 'existencias'")
        ->and($edit)->toContain('has_map')
        ->and($edit)->toContain("labelKey: 'anadir_zona'")
        ->and($edit)->not->toContain('router.reload')
        ->and($edit)->not->toContain('key={tableKey}')
        ->and($form)->not->toContain('has_map')
        ->and($form)->not->toContain("t('has_map')");
});

it('Edit expone has_map y tabs; Create no muestra el mapa', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->create(['company_id' => $company->id]);

    $this->get(route('stocks.stores.edit', $store))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Stores/Edit')
            ->where('store.has_map', false));

    $create = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Create.tsx'));
    $panel = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreZonesPanel.tsx'));
    $dialog = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreZoneDialog.tsx'));

    expect($create)->not->toContain('RecordEditLayout')
        ->and($create)->not->toContain('has_map')
        ->and($create)->not->toContain('encender_mapa')
        ->and($panel)->toContain('reloadNonce')
        ->and($panel)->not->toContain('anadir_zona')
        ->and($panel)->not->toContain('key={refreshKey}')
        ->and($panel)->not->toContain('key={tableKey}')
        ->and($dialog)->not->toContain("labelKey: 'eliminar'")
        ->and($dialog)->toContain('vista_previa');
});

it('PATCH map enciende has_map y un almacén de otra company responde 404', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingStoresUser($companyA);

    $store = Store::factory()->create(['company_id' => $companyA->id]);
    $foreign = Store::factory()->create(['company_id' => $companyB->id]);

    $this->patchJson(route('stocks.stores.map.enable', $store))
        ->assertOk()
        ->assertJsonPath('has_map', true);

    expect($store->fresh()->has_map)->toBeTrue();

    $this->patchJson(route('stocks.stores.map.enable', $foreign))->assertNotFound();
    expect(Store::withoutGlobalScopes()->whereKey($foreign->id)->value('has_map'))->toBeFalsy();
});

it('Index con solo stores.view no recibe can de create update ni delete', function () {
    actingStoresUser(Company::factory()->create(), ['stocks.access', 'stores.view']);

    $this->get(route('stocks.stores.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Stores/Index')
            ->where('can.create', false)
            ->where('can.update', false)
            ->where('can.delete', false));
});

it('deleteJson de almacén responde 204 y deja la fila soft-deleted', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->create(['company_id' => $company->id]);

    $this->deleteJson(route('stocks.stores.destroy', $store))
        ->assertNoContent();

    expect(Store::query()->whereKey($store->id)->exists())->toBeFalse()
        ->and(Store::withTrashed()->whereKey($store->id)->exists())->toBeTrue();
});

it('rechaza alta sin tipo y medidas no positivas', function () {
    actingStoresUser(Company::factory()->create());

    $this->from(route('stocks.stores.create'))
        ->post(route('stocks.stores.store'), [
            'name' => 'Sin tipo',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['type']);

    $this->from(route('stocks.stores.create'))
        ->post(route('stocks.stores.store'), [
            'name' => 'Medida cero',
            'type' => StoreType::Regular->value,
            'length_m' => '0',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['length_m']);
});

it('aísla almacenes entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $storeA = Store::factory()->create(['company_id' => $companyA->id, 'name' => 'Alm A']);
    $storeB = Store::factory()->create(['company_id' => $companyB->id, 'name' => 'Alm B']);

    actingStoresUser($companyA);

    expect(Store::query()->pluck('id')->all())
        ->toContain($storeA->id)
        ->not->toContain($storeB->id);

    $this->get(route('stocks.stores.table'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Alm A');

    $this->get(route('stocks.stores.edit', $storeB))->assertNotFound();
    $this->put(route('stocks.stores.update', $storeB), [
        'name' => 'Hacked',
        'type' => StoreType::Regular->value,
        'status' => StoreStatus::Active->value,
    ])->assertNotFound();
    $this->delete(route('stocks.stores.destroy', $storeB))->assertNotFound();
    $this->deleteJson(route('stocks.stores.destroy', $storeB))->assertNotFound();
    $this->patchJson(route('stocks.stores.status', $storeB), [
        'status' => StoreStatus::Inactive->value,
    ])->assertNotFound();
    $this->patchJson(route('stocks.stores.featured', $storeB), [
        'featured' => true,
    ])->assertNotFound();

    expect($storeB->fresh()->name)->toBe('Alm B')
        ->and($storeB->fresh()->status)->toBe(StoreStatus::Active)
        ->and($storeB->fresh()->featured)->toBeFalse();
});

it('featured es único por tipo; cero permitido; desactivar no promociona; inactivo no featured', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $first = Store::factory()->create(['company_id' => $company->id, 'type' => StoreType::Regular, 'name' => 'R1']);
    $second = Store::factory()->create(['company_id' => $company->id, 'type' => StoreType::Regular, 'name' => 'R2']);
    $incident = Store::factory()->create(['company_id' => $company->id, 'type' => StoreType::Incident, 'name' => 'I1']);

    $this->patchJson(route('stocks.stores.featured', $first), ['featured' => true])
        ->assertOk()
        ->assertJson(['featured' => true]);

    $this->patchJson(route('stocks.stores.featured', $incident), ['featured' => true])
        ->assertOk();

    expect($first->fresh()->featured)->toBeTrue()
        ->and($incident->fresh()->featured)->toBeTrue();

    $this->patchJson(route('stocks.stores.featured', $second), ['featured' => true])
        ->assertOk();

    expect($second->fresh()->featured)->toBeTrue()
        ->and($first->fresh()->featured)->toBeFalse()
        ->and($incident->fresh()->featured)->toBeTrue();

    $this->patchJson(route('stocks.stores.featured', $second), ['featured' => false])
        ->assertOk();

    expect($second->fresh()->featured)->toBeFalse()
        ->and($first->fresh()->featured)->toBeFalse();

    $this->patchJson(route('stocks.stores.featured', $second), ['featured' => true])->assertOk();
    $this->patchJson(route('stocks.stores.status', $second), ['status' => StoreStatus::Inactive->value])
        ->assertOk()
        ->assertJson(['status' => 'inactive', 'featured' => false]);

    expect($second->fresh()->featured)->toBeFalse()
        ->and($first->fresh()->featured)->toBeFalse();

    $this->patchJson(route('stocks.stores.featured', $second), ['featured' => true])
        ->assertStatus(422);
});

it('borrar el featured no promociona otro del mismo tipo ni toca otro tipo', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $featured = Store::factory()->create(['company_id' => $company->id, 'type' => StoreType::Regular, 'name' => 'R1']);
    $otherRegular = Store::factory()->create(['company_id' => $company->id, 'type' => StoreType::Regular, 'name' => 'R2']);
    $incident = Store::factory()->featured()->create([
        'company_id' => $company->id,
        'type' => StoreType::Incident,
        'name' => 'I1',
    ]);

    $this->patchJson(route('stocks.stores.featured', $featured), ['featured' => true])
        ->assertOk();

    $this->deleteJson(route('stocks.stores.destroy', $featured))
        ->assertNoContent();

    expect($otherRegular->fresh()->featured)->toBeFalse()
        ->and($incident->fresh()->featured)->toBeTrue()
        ->and(Store::query()->where('type', StoreType::Regular)->where('featured', true)->exists())->toBeFalse();
});

it('dos altas con el mismo nombre generan slugs distintos y el soft delete libera el slug', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $this->post(route('stocks.stores.store'), [
        'name' => 'Nave norte',
        'type' => StoreType::Regular->value,
    ])->assertRedirect();

    $this->post(route('stocks.stores.store'), [
        'name' => 'Nave norte',
        'type' => StoreType::Regular->value,
    ])->assertRedirect();

    $stores = Store::query()->where('name', 'Nave norte')->orderBy('id')->get();

    expect($stores)->toHaveCount(2)
        ->and($stores[0]->slug)->toBe('nave-norte')
        ->and($stores[1]->slug)->not->toBe($stores[0]->slug);

    $this->deleteJson(route('stocks.stores.destroy', $stores[0]))->assertNoContent();

    $this->post(route('stocks.stores.store'), [
        'name' => 'Nave norte',
        'type' => StoreType::Regular->value,
    ])->assertRedirect();

    $reused = Store::query()->where('slug', 'nave-norte')->firstOrFail();

    expect($reused->name)->toBe('Nave norte')
        ->and(Store::query()->where('name', 'Nave norte')->count())->toBe(2);
});

it('no cambia el tipo si el almacén es featured', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->featured()->create([
        'company_id' => $company->id,
        'type' => StoreType::Regular,
    ]);

    $this->from(route('stocks.stores.edit', $store))
        ->put(route('stocks.stores.update', $store), [
            'name' => $store->name,
            'type' => StoreType::Incident->value,
            'status' => StoreStatus::Active->value,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['type']);

    expect($store->fresh()->type)->toBe(StoreType::Regular);
});

it('calcula usable L×A×H y rechaza update manual sin choice', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $this->post(route('stocks.stores.store'), [
        'name' => 'Cubicado',
        'type' => StoreType::Regular->value,
        'length_m' => '2',
        'width_m' => '3',
        'height_m' => '4',
    ])->assertRedirect();

    $store = Store::query()->where('name', 'Cubicado')->firstOrFail();

    expect((string) $store->usable_volume)->toBe('24.000')
        ->and($store->usable_volume_manual)->toBeFalse();

    $this->put(route('stocks.stores.update', $store), [
        'name' => 'Cubicado',
        'type' => StoreType::Regular->value,
        'status' => StoreStatus::Active->value,
        'length_m' => '2',
        'width_m' => '3',
        'height_m' => '4',
        'usable_volume' => '10',
    ])->assertRedirect();

    $store->refresh();
    expect((string) $store->usable_volume)->toBe('10.000')
        ->and($store->usable_volume_manual)->toBeTrue();

    $this->from(route('stocks.stores.edit', $store))
        ->put(route('stocks.stores.update', $store), [
            'name' => 'Cubicado',
            'type' => StoreType::Regular->value,
            'status' => StoreStatus::Active->value,
            'length_m' => '5',
            'width_m' => '3',
            'height_m' => '4',
            'usable_volume' => '10',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['usable_volume_choice']);

    $this->put(route('stocks.stores.update', $store), [
        'name' => 'Cubicado',
        'type' => StoreType::Regular->value,
        'status' => StoreStatus::Active->value,
        'length_m' => '5',
        'width_m' => '3',
        'height_m' => '4',
        'usable_volume' => '10',
        'usable_volume_choice' => 'keep',
    ])->assertRedirect();

    expect((string) $store->fresh()->usable_volume)->toBe('10.000')
        ->and($store->fresh()->usable_volume_manual)->toBeTrue();

    $this->put(route('stocks.stores.update', $store), [
        'name' => 'Cubicado',
        'type' => StoreType::Regular->value,
        'status' => StoreStatus::Active->value,
        'length_m' => '5',
        'width_m' => '3',
        'height_m' => '2',
        'usable_volume' => '10',
        'usable_volume_choice' => 'recalculate',
    ])->assertRedirect();

    expect((string) $store->fresh()->usable_volume)->toBe('30.000')
        ->and($store->fresh()->usable_volume_manual)->toBeFalse();
});

it('persiste dirección opcional con town_id', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $town = Town::factory()->create();

    $this->post(route('stocks.stores.store'), [
        'name' => 'Con dirección',
        'type' => StoreType::Regular->value,
        'address' => 'Calle 1',
        'cp' => '08001',
        'town_id' => $town->id,
    ])->assertRedirect();

    $store = Store::query()->where('name', 'Con dirección')->firstOrFail();

    expect($store->address)->toBe('Calle 1')
        ->and($store->cp)->toBe('08001')
        ->and($store->town_id)->toBe($town->id);
});

it('rechaza town_id de población Inactive en alta y edición', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $inactiveTown = Town::factory()->inactive()->create();
    $store = Store::factory()->create(['company_id' => $company->id, 'name' => 'Sin pueblo']);

    $this->from(route('stocks.stores.create'))
        ->post(route('stocks.stores.store'), [
            'name' => 'Pueblo inactivo',
            'type' => StoreType::Regular->value,
            'town_id' => $inactiveTown->id,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['town_id']);

    $this->from(route('stocks.stores.edit', $store))
        ->put(route('stocks.stores.update', $store), [
            'name' => 'Sin pueblo',
            'type' => StoreType::Regular->value,
            'status' => StoreStatus::Active->value,
            'town_id' => $inactiveTown->id,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['town_id']);

    expect(Store::query()->where('name', 'Pueblo inactivo')->exists())->toBeFalse()
        ->and($store->fresh()->town_id)->toBeNull();
});

it('responde 403 sin permiso de stores', function () {
    $company = Company::factory()->create();
    $store = Store::factory()->create(['company_id' => $company->id]);

    actingStoresUser($company, ['stocks.access']);

    $this->get(route('stocks.stores.index'))->assertForbidden();
    $this->get(route('stocks.stores.table'))->assertForbidden();
    $this->get(route('stocks.stores.create'))->assertForbidden();
    $this->post(route('stocks.stores.store'), [
        'name' => 'X',
        'type' => StoreType::Regular->value,
    ])->assertForbidden();
    $this->get(route('stocks.stores.edit', $store))->assertForbidden();
    $this->put(route('stocks.stores.update', $store), [
        'name' => 'X',
        'type' => StoreType::Regular->value,
        'status' => StoreStatus::Active->value,
    ])->assertForbidden();
    $this->patchJson(route('stocks.stores.status', $store), [
        'status' => 'inactive',
    ])->assertForbidden();
    $this->patchJson(route('stocks.stores.featured', $store), [
        'featured' => true,
    ])->assertForbidden();
    $this->delete(route('stocks.stores.destroy', $store))->assertForbidden();
    $this->getJson(route('stocks.stores.geo.countries'))->assertForbidden();
});

it('cascada geo usable con stores.create o stores.update', function () {
    $company = Company::factory()->create();
    $town = Town::factory()->create();
    $province = $town->province;

    actingStoresUser($company, ['stocks.access', 'stores.create']);
    $this->getJson(route('stocks.stores.geo.countries'))->assertOk();
    $this->getJson(route('stocks.stores.geo.provinces', $province->country_id))->assertOk();
    $this->getJson(route('stocks.stores.geo.towns', $province))->assertOk();

    actingStoresUser($company, ['stocks.access', 'stores.update']);
    $this->getJson(route('stocks.stores.geo.countries'))->assertOk();
    $this->getJson(route('stocks.stores.geo.provinces', $province->country_id))->assertOk();
    $this->getJson(route('stocks.stores.geo.towns', $province))->assertOk();
});
