<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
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
function generatePickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array{ranges: array<string, array{from: string, to: string}>}
 */
function generateSmallPickingPayload(): array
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

it('previsualiza sin persistir y genera la tanda libre Active', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => generatePickingTemplate(),
    ]);

    $preview = app(GenerateStoreBins::class)->preview($zone, generateSmallPickingPayload());

    expect($preview['count'])->toBe(4)
        ->and($preview['samples'])->toBe([
            'PCK-A-01-1-A',
            'PCK-A-01-1-B',
            'PCK-A-02-1-A',
            'PCK-A-02-1-B',
        ])
        ->and($preview['collisions'])->toBe([])
        ->and(StoreBin::query()->count())->toBe(0);

    $created = app(GenerateStoreBins::class)->handle($zone, generateSmallPickingPayload());

    expect($created)->toBe(4)
        ->and(StoreBin::query()->count())->toBe(4)
        ->and(StoreBin::query()->where('status', StoreBinStatus::Active)->count())->toBe(4)
        ->and(StoreBin::query()->where('code', 'PCK-A-01-1-A')->value('created_by'))->toBe($user->id)
        ->and(StoreBin::query()->where('code', 'PCK-A-02-1-B')->value('company_id'))->toBe($company->id)
        ->and(StoreBin::query()->where('code', 'PCK-A-02-1-B')->value('store_zone_id'))->toBe($zone->id);
});

it('informa choques en preview y aborta toda la tanda si un código está ocupado', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => generatePickingTemplate(),
    ]);
    app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
            'rack' => '01',
            'level' => '1',
            'slot' => 'B',
        ],
    ]);

    $preview = app(GenerateStoreBins::class)->preview($zone, generateSmallPickingPayload());

    expect($preview['collisions'])->toBe(['PCK-A-01-1-B'])
        ->and(StoreBin::query()->count())->toBe(1);

    expect(fn () => app(GenerateStoreBins::class)->handle($zone, generateSmallPickingPayload()))
        ->toThrow(ValidationException::class);

    expect(StoreBin::query()->count())->toBe(1);
});

it('trata Inactive y soft delete como choque de la tanda', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => generatePickingTemplate(),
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

    expect(fn () => app(GenerateStoreBins::class)->handle($zone, generateSmallPickingPayload()))
        ->toThrow(ValidationException::class);

    $bin->delete();

    expect(fn () => app(GenerateStoreBins::class)->handle($zone, generateSmallPickingPayload()))
        ->toThrow(ValidationException::class);

    expect(StoreBin::withTrashed()->count())->toBe(1);
});

it('company A no genera huecos en una zona de company B', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => generatePickingTemplate(),
    ]);

    actingStoresUser($companyA);

    expect(fn () => app(GenerateStoreBins::class)->handle(
        StoreZone::withoutGlobalScopes()->findOrFail($zoneB->id),
        generateSmallPickingPayload(),
    ))->toThrow(ValidationException::class);

    expect(StoreBin::withoutGlobalScopes()->count())->toBe(0);
});
