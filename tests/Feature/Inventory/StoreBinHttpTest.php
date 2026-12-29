<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

/**
 * @return array{separator: string, segments: list<string>}
 */
function httpBinPickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array{aisle: string, rack: string, level: string, slot: string}
 */
function httpBinPickingSegments(string $slot = 'B'): array
{
    return [
        'aisle' => 'A',
        'rack' => '03',
        'level' => '02',
        'slot' => $slot,
    ];
}

it('expone rutas nested de huecos bajo /admin/stocks/stores/{store}/zones/{zone}', function () {
    expect(Route::has('stocks.stores.zones.bins.index'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.bins.table'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.bins.store'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.bins.status'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.bins.update'))->toBeFalse()
        ->and(Route::has('stocks.stores.zones.bins.destroy'))->toBeFalse()
        ->and(route('stocks.stores.zones.bins.table', [1, 2], absolute: false))
        ->toBe('/admin/stocks/stores/1/zones/2/bins/table');
});

it('abre el listado Inertia de huecos de la zona y el Edit lee tab zonas', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpBinPickingTemplate(),
    ]);

    $this->get(route('stocks.stores.zones.bins.index', [$store, $zone]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Inventory/Stores/Bins/Index')
            ->where('store.id', $store->id)
            ->where('zone.id', $zone->id)
            ->where('zone.code', 'PCK'));

    $this->get(route('stocks.stores.edit', $store).'?tab=zonas')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Inventory/Stores/Edit'));

    $panel = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreZonesPanel.tsx'));
    $edit = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Edit.tsx'));
    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Bins/Index.tsx'));
    $dialog = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreBinDialog.tsx'));

    expect($panel)->toContain("labelKey: 'huecos'")
        ->and($panel)->toContain('actionsColumnSlots={2}')
        ->and($edit)->toContain("get('tab')")
        ->and($edit)->toContain("'zonas'")
        ->and($index)->toContain('tab=zonas')
        ->and($index)->toContain('ServerTable')
        ->and($index)->toContain("labelKey: 'anadir_hueco'")
        ->and($index)->toContain('toggle-status')
        ->and($index)->toContain('reloadNonce')
        ->and($index)->not->toContain("labelKey: 'eliminar'")
        ->and($index)->not->toContain("id: 'edit'")
        ->and($index)->not->toContain('key={tableKey}')
        ->and($dialog)->toContain('vista_previa')
        ->and($dialog)->toContain('segments')
        ->and($dialog)->toContain("startsWith('segments.')")
        ->and($dialog)->toContain('errors[segment]')
        ->and($dialog)->toContain('errors.form');
});

it('crea un hueco HTTP por tramos y lista solo los de la zona', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpBinPickingTemplate(),
    ]);
    $other = app(CreateStoreZone::class)->handle($store, [
        'code' => 'CMP',
        'name' => 'Campa',
        'template' => ['separator' => '-', 'segments' => ['slot']],
    ]);
    app(CreateStoreBin::class)->handle($other, ['segments' => ['slot' => 'Z1']]);

    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'segments' => [
            'aisle' => 'a',
            'rack' => '03',
            'level' => '02',
            'slot' => 'b',
        ],
    ])->assertCreated()
        ->assertJsonPath('data.code', 'PCK-A-03-02-B')
        ->assertJsonPath('data.status', 'active');

    $bin = StoreBin::query()->where('code', 'PCK-A-03-02-B')->firstOrFail();

    expect($bin->created_by)->toBe($user->id)
        ->and($bin->status)->toBe(StoreBinStatus::Active);

    $this->getJson(route('stocks.stores.zones.bins.table', [$store, $zone]))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.code', 'PCK-A-03-02-B')
        ->assertJsonPath('data.0.quantity', '0.000');
});

it('rechaza tramos incompletos, código libre y unique', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpBinPickingTemplate(),
    ]);

    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'segments' => [
            'aisle' => 'A',
            'rack' => '03',
        ],
    ])->assertUnprocessable();

    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'code' => 'PCK-A-03-02-B',
    ])->assertUnprocessable();

    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'segments' => httpBinPickingSegments(),
    ])->assertCreated();

    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'segments' => httpBinPickingSegments(),
    ])->assertUnprocessable();

    expect(StoreBin::query()->count())->toBe(1);
});

it('desactiva un hueco sin reciclar el código y permite reactivar', function () {
    $company = Company::factory()->create();
    $author = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpBinPickingTemplate(),
    ]);
    $bin = app(CreateStoreBin::class)->handle($zone, ['segments' => httpBinPickingSegments()]);

    $editor = actingStoresUser($company);

    $this->patchJson(route('stocks.stores.zones.bins.status', [$store, $zone, $bin]), [
        'status' => 'inactive',
    ])->assertOk()
        ->assertJsonPath('status', 'inactive');

    expect($bin->fresh()->status)->toBe(StoreBinStatus::Inactive)
        ->and($bin->fresh()->code)->toBe('PCK-A-03-02-B')
        ->and($bin->fresh()->created_by)->toBe($author->id)
        ->and($bin->fresh()->updated_by)->toBe($editor->id);

    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'segments' => httpBinPickingSegments(),
    ])->assertUnprocessable();

    $this->patchJson(route('stocks.stores.zones.bins.status', [$store, $zone, $bin]), [
        'status' => 'active',
    ])->assertOk()
        ->assertJsonPath('status', 'active');

    expect($bin->fresh()->code)->toBe('PCK-A-03-02-B');

    $this->patchJson(route('stocks.stores.zones.bins.status', [$store, $zone, $bin]), [
        'status' => 'archived',
    ])->assertUnprocessable();

    expect($bin->fresh()->status)->toBe(StoreBinStatus::Active);
});

it('devuelve 404 si la zona o el hueco pertenecen a otro padre', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $otherStore = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpBinPickingTemplate(),
    ]);
    $foreignZone = app(CreateStoreZone::class)->handle($otherStore, [
        'code' => 'PCK',
        'name' => 'Otra',
        'template' => httpBinPickingTemplate(),
    ]);
    $foreignBin = app(CreateStoreBin::class)->handle($foreignZone, [
        'segments' => httpBinPickingSegments(),
    ]);

    $this->get(route('stocks.stores.zones.bins.index', [$store, $foreignZone]))->assertNotFound();
    $this->getJson(route('stocks.stores.zones.bins.table', [$store, $foreignZone]))->assertNotFound();
    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $foreignZone]), [
        'segments' => httpBinPickingSegments('C'),
    ])->assertNotFound();
    $this->patchJson(route('stocks.stores.zones.bins.status', [$store, $zone, $foreignBin]), [
        'status' => 'inactive',
    ])->assertNotFound();
});

it('responde 403 sin permiso de edición del almacén', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpBinPickingTemplate(),
    ]);
    $bin = app(CreateStoreBin::class)->handle($zone, ['segments' => httpBinPickingSegments()]);

    actingStoresUser($company, ['stocks.access', 'stores.view']);

    $this->get(route('stocks.stores.zones.bins.index', [$store, $zone]))->assertForbidden();
    $this->getJson(route('stocks.stores.zones.bins.table', [$store, $zone]))->assertForbidden();
    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'segments' => httpBinPickingSegments('C'),
    ])->assertForbidden();
    $this->patchJson(route('stocks.stores.zones.bins.status', [$store, $zone, $bin]), [
        'status' => 'inactive',
    ])->assertForbidden();
});

it('aísla huecos nested entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => httpBinPickingTemplate(),
    ]);
    $binB = app(CreateStoreBin::class)->handle($zoneB, ['segments' => httpBinPickingSegments()]);

    actingStoresUser($companyA);
    $storeA = Store::factory()->hasMap()->create(['company_id' => $companyA->id]);
    $zoneA = app(CreateStoreZone::class)->handle($storeA, [
        'code' => 'PCK',
        'name' => 'Picking A',
        'template' => httpBinPickingTemplate(),
    ]);

    $this->get(route('stocks.stores.zones.bins.index', [$storeB, $zoneB]))->assertNotFound();
    $this->getJson(route('stocks.stores.zones.bins.table', [$storeB, $zoneB]))->assertNotFound();
    $this->postJson(route('stocks.stores.zones.bins.store', [$storeB, $zoneB]), [
        'segments' => httpBinPickingSegments('C'),
    ])->assertNotFound();
    $this->patchJson(route('stocks.stores.zones.bins.status', [$storeB, $zoneB, $binB]), [
        'status' => 'inactive',
    ])->assertNotFound();
    $this->patchJson(route('stocks.stores.zones.bins.status', [$storeA, $zoneA, $binB]), [
        'status' => 'inactive',
    ])->assertNotFound();
});

it('V-21 bloquea rutas nested de huecos si stocks está apagado', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpBinPickingTemplate(),
    ]);

    app(DisableModuleForCompany::class)->handle(
        $company,
        Module::query()->where('slug', 'stocks')->firstOrFail(),
    );

    $bin = app(CreateStoreBin::class)->handle($zone, ['segments' => httpBinPickingSegments()]);

    $this->get(route('stocks.stores.zones.bins.index', [$store, $zone]))->assertForbidden();
    $this->getJson(route('stocks.stores.zones.bins.table', [$store, $zone]))->assertForbidden();
    $this->postJson(route('stocks.stores.zones.bins.store', [$store, $zone]), [
        'segments' => httpBinPickingSegments(),
    ])->assertForbidden();
    $this->patchJson(route('stocks.stores.zones.bins.status', [$store, $zone, $bin]), [
        'status' => 'inactive',
    ])->assertForbidden();
});
