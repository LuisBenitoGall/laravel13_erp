<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Actions\ExpandStoreBins;
use App\Domains\Inventory\Actions\GenerateStoreBins;
use App\Domains\Inventory\Enums\StoreBinStatus;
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
function expandPickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array{ranges: array<string, array{from: string, to: string}>}
 */
function expandSmallPickingPayload(): array
{
    return [
        'ranges' => [
            'aisle' => ['from' => 'A', 'to' => 'A'],
            'rack' => ['from' => '01', 'to' => '02'],
            'level' => ['from' => '1', 'to' => '1'],
            'slot' => ['from' => 'A', 'to' => 'B'],
        ],
    ];
}

it('previsualiza nuevos vs existentes sin persistir y amplía solo los libres Active', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => expandPickingTemplate(),
    ]);
    app(GenerateStoreBins::class)->handle($zone, expandSmallPickingPayload());

    $payload = expandSmallPickingPayload();
    $payload['ranges']['aisle'] = ['from' => 'A', 'to' => 'B'];

    $preview = app(ExpandStoreBins::class)->preview($zone, $payload);

    expect($preview['created'])->toBe(4)
        ->and($preview['skipped'])->toBe(4)
        ->and($preview['samples'])->toBe([
            'PCK-B-01-1-A',
            'PCK-B-01-1-B',
            'PCK-B-02-1-A',
            'PCK-B-02-1-B',
        ])
        ->and(StoreBin::query()->count())->toBe(4);

    $result = app(ExpandStoreBins::class)->handle($zone, $payload);

    expect($result['created'])->toBe(4)
        ->and($result['skipped'])->toBe(4)
        ->and(StoreBin::query()->count())->toBe(8)
        ->and(StoreBin::query()->where('status', StoreBinStatus::Active)->count())->toBe(8)
        ->and(StoreBin::query()->where('code', 'PCK-B-01-1-A')->value('created_by'))->toBe($user->id)
        ->and(StoreBin::query()->where('code', 'PCK-B-02-1-B')->value('company_id'))->toBe($company->id)
        ->and(StoreBin::query()->where('code', 'PCK-B-02-1-B')->value('store_zone_id'))->toBe($zone->id);
});

it('salta Inactive y eliminados sin reactivar ni restaurar', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => expandPickingTemplate(),
    ]);
    $inactive = app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
            'rack' => '01',
            'level' => '1',
            'slot' => 'A',
        ],
    ]);
    $inactive->update(['status' => StoreBinStatus::Inactive]);

    $trashed = app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
            'rack' => '01',
            'level' => '1',
            'slot' => 'B',
        ],
    ]);
    $trashed->delete();

    $result = app(ExpandStoreBins::class)->handle($zone, expandSmallPickingPayload());

    expect($result['created'])->toBe(2)
        ->and($result['skipped'])->toBe(2)
        ->and($inactive->fresh()->status)->toBe(StoreBinStatus::Inactive)
        ->and(StoreBin::withTrashed()->whereKey($trashed->id)->first()?->trashed())->toBeTrue()
        ->and(StoreBin::query()->where('code', 'PCK-A-01-1-A')->count())->toBe(1)
        ->and(StoreBin::withTrashed()->where('code', 'PCK-A-01-1-B')->count())->toBe(1)
        ->and(StoreBin::query()->where('code', 'PCK-A-02-1-A')->exists())->toBeTrue()
        ->and(StoreBin::query()->where('code', 'PCK-A-02-1-B')->exists())->toBeTrue();
});

it('rechaza ampliar si todos los códigos ya existen', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => expandPickingTemplate(),
    ]);
    app(GenerateStoreBins::class)->handle($zone, expandSmallPickingPayload());

    $preview = app(ExpandStoreBins::class)->preview($zone, expandSmallPickingPayload());

    expect($preview['created'])->toBe(0)
        ->and($preview['skipped'])->toBe(4)
        ->and($preview['samples'])->toBe([])
        ->and(StoreBin::query()->count())->toBe(4);

    expect(fn () => app(ExpandStoreBins::class)->handle($zone, expandSmallPickingPayload()))
        ->toThrow(ValidationException::class);

    expect(StoreBin::query()->count())->toBe(4);
});

it('rechaza ancho distinto y tope sobre la expansión', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => expandPickingTemplate(),
    ]);

    $mixed = expandSmallPickingPayload();
    $mixed['ranges']['rack'] = ['from' => '1', 'to' => '08'];

    expect(fn () => app(ExpandStoreBins::class)->handle($zone, $mixed))
        ->toThrow(ValidationException::class);

    $tooBig = expandSmallPickingPayload();
    $tooBig['ranges']['rack'] = ['from' => '0001', 'to' => '2001'];

    expect(fn () => app(ExpandStoreBins::class)->handle($zone, $tooBig))
        ->toThrow(ValidationException::class);

    expect(StoreBin::query()->count())->toBe(0);
});

it('Generar sigue abortando si hay choque', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => expandPickingTemplate(),
    ]);
    app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
            'rack' => '01',
            'level' => '1',
            'slot' => 'B',
        ],
    ]);

    expect(fn () => app(GenerateStoreBins::class)->handle($zone, expandSmallPickingPayload()))
        ->toThrow(ValidationException::class);

    expect(StoreBin::query()->count())->toBe(1);
});

it('company A no amplía huecos en una zona de company B', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => expandPickingTemplate(),
    ]);

    actingStoresUser($companyA);

    expect(fn () => app(ExpandStoreBins::class)->handle(
        StoreZone::withoutGlobalScopes()->findOrFail($zoneB->id),
        expandSmallPickingPayload(),
    ))->toThrow(ValidationException::class);

    expect(StoreBin::withoutGlobalScopes()->count())->toBe(0);
});
