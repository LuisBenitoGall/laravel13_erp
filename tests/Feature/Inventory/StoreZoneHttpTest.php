<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone rutas nested de zonas bajo /admin/stocks/stores/{store}', function () {
    expect(Route::has('stocks.stores.map.enable'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.table'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.store'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.update'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.destroy'))->toBeFalse()
        ->and(route('stocks.stores.zones.table', 1, absolute: false))->toBe('/admin/stocks/stores/1/zones/table');
});

it('crea zonas HTTP con plantillas distintas y lista solo las del almacén', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $other = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    app(CreateStoreZone::class)->handle($other, [
        'code' => 'OTH',
        'name' => 'Otra',
        'template' => ['separator' => '-', 'segments' => ['slot']],
    ]);

    $this->postJson(route('stocks.stores.zones.store', $store), [
        'code' => 'pck',
        'name' => 'Picking',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ])->assertCreated()
        ->assertJsonPath('data.code', 'PCK')
        ->assertJsonPath('data.has_bins', false);

    $this->postJson(route('stocks.stores.zones.store', $store), [
        'code' => 'CMP',
        'name' => 'Campa',
        'segments' => ['slot'],
    ])->assertCreated()
        ->assertJsonPath('data.template.segments', ['slot']);

    $this->getJson(route('stocks.stores.zones.table', $store))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.code', 'CMP');
});

it('rechaza el alta de zona si el mapa está apagado', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->create(['company_id' => $company->id]);

    $this->postJson(route('stocks.stores.zones.store', $store), [
        'code' => 'PCK',
        'name' => 'Picking',
        'segments' => ['slot'],
    ])->assertUnprocessable();

    expect(StoreZone::query()->count())->toBe(0);
});

it('actualiza una zona y rechaza plantilla con huecos', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => ['separator' => '-', 'segments' => ['aisle', 'rack', 'level', 'slot']],
    ]);

    $this->putJson(route('stocks.stores.zones.update', [$store, $zone]), [
        'code' => 'PCK',
        'name' => 'Picking norte',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ])->assertOk()
        ->assertJsonPath('data.name', 'Picking norte');

    expect($zone->fresh()->updated_by)->toBe($user->id);

    app(CreateStoreBin::class)->handle($zone->fresh(), [
        'segments' => ['aisle' => 'A', 'rack' => '03', 'level' => '02', 'slot' => 'B'],
    ]);

    $this->putJson(route('stocks.stores.zones.update', [$store, $zone]), [
        'code' => 'PCK',
        'name' => 'Picking norte',
        'segments' => ['slot'],
    ])->assertUnprocessable();

    expect($zone->fresh()->template['segments'])->toBe(['aisle', 'rack', 'level', 'slot']);

    $this->getJson(route('stocks.stores.zones.table', $store))
        ->assertOk()
        ->assertJsonPath('data.0.has_bins', true);
});

it('devuelve 404 si la zona pertenece a otro almacén', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $other = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $foreignZone = app(CreateStoreZone::class)->handle($other, [
        'code' => 'OTH',
        'name' => 'Otra',
        'template' => ['separator' => '-', 'segments' => ['slot']],
    ]);

    $this->putJson(route('stocks.stores.zones.update', [$store, $foreignZone]), [
        'code' => 'OTH',
        'name' => 'Hack',
        'segments' => ['slot'],
    ])->assertNotFound();
});

it('responde 403 sin permiso de edición del almacén', function () {
    $company = Company::factory()->create();
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    actingStoresUser($company, ['stocks.access', 'stores.view']);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => ['separator' => '-', 'segments' => ['slot']],
    ]);

    $this->getJson(route('stocks.stores.zones.table', $store))->assertForbidden();
    $this->postJson(route('stocks.stores.zones.store', $store), [
        'code' => 'CMP',
        'name' => 'Campa',
        'segments' => ['slot'],
    ])->assertForbidden();
    $this->putJson(route('stocks.stores.zones.update', [$store, $zone]), [
        'code' => 'PCK',
        'name' => 'Hack',
        'segments' => ['slot'],
    ])->assertForbidden();
    $this->patchJson(route('stocks.stores.map.enable', $store))->assertForbidden();
});

it('aísla zonas nested entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => ['separator' => '-', 'segments' => ['slot']],
    ]);

    actingStoresUser($companyA);
    $storeA = Store::factory()->hasMap()->create(['company_id' => $companyA->id]);

    $this->getJson(route('stocks.stores.zones.table', $storeB))->assertNotFound();
    $this->postJson(route('stocks.stores.zones.store', $storeB), [
        'code' => 'NEW',
        'name' => 'Intrusa',
        'segments' => ['slot'],
    ])->assertNotFound();
    $this->putJson(route('stocks.stores.zones.update', [$storeB, $zoneB]), [
        'code' => 'PIC',
        'name' => 'Hack',
        'segments' => ['slot'],
    ])->assertNotFound();
    $this->putJson(route('stocks.stores.zones.update', [$storeA, $zoneB]), [
        'code' => 'PIC',
        'name' => 'Hack',
        'segments' => ['slot'],
    ])->assertNotFound();
    $this->patchJson(route('stocks.stores.map.enable', $storeB))->assertNotFound();
});

it('V-21 bloquea rutas nested de zonas si stocks está apagado', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);

    app(DisableModuleForCompany::class)->handle(
        $company,
        Module::query()->where('slug', 'stocks')->firstOrFail(),
    );

    $this->getJson(route('stocks.stores.zones.table', $store))->assertForbidden();
    $this->postJson(route('stocks.stores.zones.store', $store), [
        'code' => 'PCK',
        'name' => 'Picking',
        'segments' => ['slot'],
    ])->assertForbidden();
    $this->patchJson(route('stocks.stores.map.enable', $store))->assertForbidden();
});

it('Auditable rellena updated_by al editar la zona por HTTP', function () {
    $company = Company::factory()->create();
    $author = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => ['separator' => '-', 'segments' => ['slot']],
    ]);

    $editor = actingStoresUser($company);

    $this->putJson(route('stocks.stores.zones.update', [$store, $zone]), [
        'code' => 'PCK',
        'name' => 'Picking editado',
        'segments' => ['slot'],
    ])->assertOk();

    expect($zone->fresh()->created_by)->toBe($author->id)
        ->and($zone->fresh()->updated_by)->toBe($editor->id)
        ->and($editor->id)->not->toBe($author->id);
});
