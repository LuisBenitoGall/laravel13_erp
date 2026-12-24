<?php

use App\Domains\Admin\Actions\DisableModuleForCompany;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Actions\GenerateStoreBins;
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
function httpExpandPickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array{ranges: array<string, array{from: string, to: string}>}
 */
function httpExpandSmallPickingPayload(): array
{
    return [
        'ranges' => [
            'aisle' => ['from' => 'a', 'to' => 'a'],
            'rack' => ['from' => '01', 'to' => '02'],
            'level' => ['from' => '1', 'to' => '1'],
            'slot' => ['from' => 'a', 'to' => 'b'],
        ],
    ];
}

it('expone preview y expand bajo /admin antes de {bin}', function () {
    expect(Route::has('stocks.stores.zones.bins.expand.preview'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.bins.expand'))->toBeTrue()
        ->and(route('stocks.stores.zones.bins.expand.preview', [1, 2], absolute: false))
        ->toBe('/admin/stocks/stores/1/zones/2/bins/expand/preview')
        ->and(route('stocks.stores.zones.bins.expand', [1, 2], absolute: false))
        ->toBe('/admin/stocks/stores/1/zones/2/bins/expand');
});

it('muestra el CTA Ampliar arriba junto a Añadir y Generar', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);

    $this->get(route('stocks.stores.zones.bins.index', [$store, $zone]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Inventory/Stores/Bins/Index'));

    $index = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/Bins/Index.tsx'));
    $dialog = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreBinExpandDialog.tsx'));
    $generate = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreBinGenerateDialog.tsx'));
    $manual = (string) file_get_contents(resource_path('js/Pages/Inventory/Stores/components/StoreBinDialog.tsx'));

    expect($index)->toContain("labelKey: 'ampliar_huecos'")
        ->and($index)->toContain("labelKey: 'generar_huecos'")
        ->and($index)->toContain("labelKey: 'anadir_hueco'")
        ->and($index)->toContain('reloadNonce')
        ->and($index)->toContain('StoreBinExpandDialog')
        ->and($index)->toContain('StoreBinGenerateDialog')
        ->and($index)->toContain('StoreBinDialog')
        ->and($dialog)->toContain('previsualizar')
        ->and($dialog)->toContain('confirmar')
        ->and($dialog)->toContain('expand/preview')
        ->and($dialog)->toContain('huecos_nuevos')
        ->and($dialog)->toContain('huecos_ya_existentes')
        ->and($dialog)->toContain('muestra_codigos')
        ->and($generate)->toContain('generate/preview')
        ->and($manual)->toContain('anadir_hueco');
});

it('previsualiza sin persistir y amplía solo los libres', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);
    app(GenerateStoreBins::class)->handle($zone, httpExpandSmallPickingPayload());

    $payload = httpExpandSmallPickingPayload();
    $payload['ranges']['aisle'] = ['from' => 'A', 'to' => 'B'];

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), $payload)
        ->assertOk()
        ->assertJsonPath('created', 4)
        ->assertJsonPath('skipped', 4)
        ->assertJsonPath('samples.0', 'PCK-B-01-1-A');

    expect(StoreBin::query()->count())->toBe(4);

    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), $payload)
        ->assertCreated()
        ->assertJsonPath('created', 4)
        ->assertJsonPath('skipped', 4);

    $bin = StoreBin::query()->where('code', 'PCK-B-01-1-A')->firstOrFail();

    expect(StoreBin::query()->count())->toBe(8)
        ->and($bin->status)->toBe(StoreBinStatus::Active)
        ->and($bin->created_by)->toBe($user->id)
        ->and($bin->store_zone_id)->toBe($zone->id)
        ->and($bin->company_id)->toBe($company->id);
});

it('rechaza ancho distinto, tope, cero nuevos y sigue abortando Generar si hay choque', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);

    $mixed = httpExpandSmallPickingPayload();
    $mixed['ranges']['rack'] = ['from' => '1', 'to' => '08'];

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), $mixed)
        ->assertUnprocessable();
    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), $mixed)
        ->assertUnprocessable();

    $tooBig = httpExpandSmallPickingPayload();
    $tooBig['ranges']['rack'] = ['from' => '0001', 'to' => '2001'];

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), $tooBig)
        ->assertUnprocessable();
    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), $tooBig)
        ->assertUnprocessable();

    expect(StoreBin::query()->count())->toBe(0);

    app(GenerateStoreBins::class)->handle($zone, httpExpandSmallPickingPayload());

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertOk()
        ->assertJsonPath('created', 0)
        ->assertJsonPath('skipped', 4);

    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertUnprocessable();

    expect(StoreBin::query()->count())->toBe(4);

    $this->postJson(route('stocks.stores.zones.bins.generate', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertUnprocessable();

    expect(StoreBin::query()->count())->toBe(4);
});

it('salta Inactive en expand HTTP y no toca otra zona', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);
    $otherZone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'CMP',
        'name' => 'Campa',
        'template' => httpExpandPickingTemplate(),
    ]);
    $bin = app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
            'rack' => '01',
            'level' => '1',
            'slot' => 'A',
        ],
    ]);
    $bin->update(['status' => StoreBinStatus::Inactive]);

    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertCreated()
        ->assertJsonPath('created', 3)
        ->assertJsonPath('skipped', 1);

    expect($bin->fresh()->status)->toBe(StoreBinStatus::Inactive)
        ->and(StoreBin::query()->where('store_zone_id', $zone->id)->count())->toBe(4)
        ->and(StoreBin::query()->where('store_zone_id', $otherZone->id)->count())->toBe(0);
});

it('limita la muestra de preview expand a 8 códigos nuevos', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);
    app(GenerateStoreBins::class)->handle($zone, httpExpandSmallPickingPayload());

    $payload = httpExpandSmallPickingPayload();
    $payload['ranges']['aisle'] = ['from' => 'A', 'to' => 'D'];

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), $payload)
        ->assertOk()
        ->assertJsonPath('created', 12)
        ->assertJsonPath('skipped', 4)
        ->assertJsonCount(8, 'samples')
        ->assertJsonPath('samples.0', 'PCK-B-01-1-A');

    expect(StoreBin::query()->count())->toBe(4);
});

it('salta un hueco eliminado en expand HTTP sin restaurarlo', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);
    $bin = app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
            'rack' => '01',
            'level' => '1',
            'slot' => 'A',
        ],
    ]);
    $bin->delete();

    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertCreated()
        ->assertJsonPath('created', 3)
        ->assertJsonPath('skipped', 1);

    expect(StoreBin::withTrashed()->whereKey($bin->id)->first()?->trashed())->toBeTrue()
        ->and(StoreBin::query()->where('code', 'PCK-A-01-1-A')->exists())->toBeFalse()
        ->and(StoreBin::query()->count())->toBe(3);
});

it('redirige preview y expand si no hay sesión', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);

    auth()->logout();

    $this->post(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertRedirect(route('login'));
    $this->post(route('stocks.stores.zones.bins.expand', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertRedirect(route('login'));

    expect(StoreBin::query()->count())->toBe(0);
});

it('devuelve 404 si la zona pertenece a otro almacén', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $otherStore = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $foreignZone = app(CreateStoreZone::class)->handle($otherStore, [
        'code' => 'PCK',
        'name' => 'Otra',
        'template' => httpExpandPickingTemplate(),
    ]);

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $foreignZone]), httpExpandSmallPickingPayload())
        ->assertNotFound();
    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $foreignZone]), httpExpandSmallPickingPayload())
        ->assertNotFound();
});

it('responde 403 sin permiso de edición del almacén', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);

    actingStoresUser($company, ['stocks.access', 'stores.view']);

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertForbidden();
    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertForbidden();

    expect(StoreBin::query()->count())->toBe(0);
});

it('aísla expand nested entre companies (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => httpExpandPickingTemplate(),
    ]);

    actingStoresUser($companyA);

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$storeB, $zoneB]), httpExpandSmallPickingPayload())
        ->assertNotFound();
    $this->postJson(route('stocks.stores.zones.bins.expand', [$storeB, $zoneB]), httpExpandSmallPickingPayload())
        ->assertNotFound();

    expect(StoreBin::withoutGlobalScopes()->count())->toBe(0);
});

it('V-21 bloquea preview y expand si stocks está apagado', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => httpExpandPickingTemplate(),
    ]);

    app(DisableModuleForCompany::class)->handle(
        $company,
        Module::query()->where('slug', 'stocks')->firstOrFail(),
    );

    $this->postJson(route('stocks.stores.zones.bins.expand.preview', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertForbidden();
    $this->postJson(route('stocks.stores.zones.bins.expand', [$store, $zone]), httpExpandSmallPickingPayload())
        ->assertForbidden();
});
