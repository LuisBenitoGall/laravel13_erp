<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Actions\UpdateStoreZone;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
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
function updatePickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array{separator: string, segments: list<string>}
 */
function updateCampaTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['slot'],
    ];
}

it('renombra una zona sin huecos a un código libre', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]);

    $updated = app(UpdateStoreZone::class)->handle($store, $zone, [
        'code' => 'PIC',
        'name' => 'Picking fino',
        'template' => updatePickingTemplate(),
    ]);

    expect($updated->code)->toBe('PIC')
        ->and($updated->name)->toBe('Picking fino')
        ->and($updated->template)->toBe(updatePickingTemplate())
        ->and($updated->updated_by)->toBe($user->id);
});

it('rechaza un código de zona duplicado al editar', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    app(CreateStoreZone::class)->handle($store, [
        'code' => 'CMP',
        'name' => 'Campa',
        'template' => updateCampaTemplate(),
    ]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]);

    expect(fn () => app(UpdateStoreZone::class)->handle($store, $zone, [
        'code' => 'CMP',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]))->toThrow(ValidationException::class);

    expect($zone->fresh()->code)->toBe('PCK');
});

it('bloquea el cambio de plantilla si la zona tiene huecos eliminados', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]);
    $bin = app(CreateStoreBin::class)->handle($zone, [
        'segments' => ['aisle' => 'A', 'rack' => '03', 'level' => '02', 'slot' => 'B'],
    ]);
    $bin->delete();

    expect(fn () => app(UpdateStoreZone::class)->handle($store, $zone, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => updateCampaTemplate(),
    ]))->toThrow(ValidationException::class);

    expect($zone->fresh()->template)->toBe(updatePickingTemplate());
});

it('cascada el primer tramo de huecos vivos y eliminados al renombrar la zona', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]);
    $live = app(CreateStoreBin::class)->handle($zone, [
        'segments' => ['aisle' => 'A', 'rack' => '03', 'level' => '02', 'slot' => 'B'],
    ]);
    $trashed = app(CreateStoreBin::class)->handle($zone, [
        'segments' => ['aisle' => 'A', 'rack' => '03', 'level' => '02', 'slot' => 'C'],
    ]);
    $trashed->delete();

    app(UpdateStoreZone::class)->handle($store, $zone, [
        'code' => 'PIC',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]);

    expect($zone->fresh()->code)->toBe('PIC')
        ->and($live->fresh()->code)->toBe('PIC-A-03-02-B')
        ->and($live->fresh()->id)->toBe($live->id)
        ->and(StoreBin::withTrashed()->whereKey($trashed->id)->value('code'))->toBe('PIC-A-03-02-C')
        ->and(StoreBin::withTrashed()->whereKey($trashed->id)->value('id'))->toBe($trashed->id);
});

it('aborta el rename si un código de hueco resultante ya existe en el almacén', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $picking = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]);
    $other = app(CreateStoreZone::class)->handle($store, [
        'code' => 'CMP',
        'name' => 'Campa',
        'template' => updatePickingTemplate(),
    ]);
    $bin = app(CreateStoreBin::class)->handle($picking, [
        'segments' => ['aisle' => 'A', 'rack' => '03', 'level' => '02', 'slot' => 'B'],
    ]);
    StoreBin::factory()->create([
        'store_zone_id' => $other->id,
        'store_id' => $store->id,
        'company_id' => $company->id,
        'code' => 'PIC-A-03-02-B',
    ]);

    expect(fn () => app(UpdateStoreZone::class)->handle($store, $picking, [
        'code' => 'PIC',
        'name' => 'Picking',
        'template' => updatePickingTemplate(),
    ]))->toThrow(ValidationException::class);

    expect($picking->fresh()->code)->toBe('PCK')
        ->and($bin->fresh()->code)->toBe('PCK-A-03-02-B');
});

it('company A no actualiza una zona de un almacén de company B', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => updatePickingTemplate(),
    ]);

    actingStoresUser($companyA);

    expect(fn () => app(UpdateStoreZone::class)->handle(
        Store::withoutGlobalScopes()->findOrFail($storeB->id),
        StoreZone::withoutGlobalScopes()->findOrFail($zoneB->id),
        [
            'code' => 'PIC',
            'name' => 'Hack',
            'template' => updatePickingTemplate(),
        ],
    ))->toThrow(ValidationException::class);

    expect(StoreZone::withoutGlobalScopes()->whereKey($zoneB->id)->value('code'))->toBe('PCK');
});
