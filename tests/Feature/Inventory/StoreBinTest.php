<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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
function binPickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array{aisle: string, rack: string, level: string, slot: string}
 */
function binPickingSegments(string $slot = 'B'): array
{
    return [
        'aisle' => 'A',
        'rack' => '03',
        'level' => '02',
        'slot' => $slot,
    ];
}

it('crea store_bins con tenant, zona, status y unique de código', function () {
    expect(Schema::hasTable('store_bins'))->toBeTrue()
        ->and(Schema::hasColumns('store_bins', [
            'company_id',
            'store_id',
            'store_zone_id',
            'code',
            'status',
            'created_by',
            'updated_by',
            'deleted_at',
        ]))->toBeTrue();

    $bin = StoreBin::factory()->create();

    expect($bin->status)->toBe(StoreBinStatus::Active);

    $statusColumn = collect(Schema::getColumns('store_bins'))
        ->firstWhere('name', 'status');
    $statusLength = is_array($statusColumn) ? ($statusColumn['length'] ?? null) : null;

    if (is_numeric($statusLength)) {
        expect((int) $statusLength)->toBe(32);
    } else {
        expect(database_path('migrations/2026_12_23_113544_change_store_bins_status_to_string_32.php'))
            ->toBeFile();
    }
});

it('persiste un hueco de picking identificado por la ruta completa', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => binPickingTemplate(),
    ]);

    $bin = app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'a',
            'rack' => '03',
            'level' => '02',
            'slot' => 'b',
        ],
    ]);

    expect($bin->code)->toBe('PCK-A-03-02-B')
        ->and($bin->status)->toBe(StoreBinStatus::Active)
        ->and($bin->store_id)->toBe($store->id)
        ->and($bin->store_zone_id)->toBe($zone->id)
        ->and($bin->company_id)->toBe($company->id)
        ->and($bin->created_by)->toBe($user->id)
        ->and($bin->updated_by)->toBe($user->id);
});

it('persiste un hueco de campa y rechaza un código de picking sobre esa zona', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'CMP',
        'name' => 'Campa',
        'template' => [
            'separator' => '-',
            'segments' => ['slot'],
        ],
    ]);

    $bin = app(CreateStoreBin::class)->handle($zone, [
        'segments' => ['slot' => 'b1'],
    ]);

    expect($bin->code)->toBe('CMP-B1')
        ->and($bin->store_zone_id)->toBe($zone->id);

    expect(fn () => app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
        ],
    ]))->toThrow(ValidationException::class);

    expect(StoreBin::query()->count())->toBe(1);
});

it('rechaza un tramo de hueco con caracteres fuera de A-Z0-9', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => binPickingTemplate(),
    ]);

    expect(fn () => app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A*',
            'rack' => '03',
            'level' => '02',
            'slot' => 'B',
        ],
    ]))->toThrow(ValidationException::class);

    expect(StoreBin::query()->count())->toBe(0);
});

it('rechaza un código de hueco incoherente con la plantilla', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => binPickingTemplate(),
    ]);

    expect(fn () => app(CreateStoreBin::class)->handle($zone, [
        'segments' => [
            'aisle' => 'A',
            'rack' => '03',
        ],
    ]))->toThrow(ValidationException::class);
});

it('rechaza el mismo código de hueco en el almacén incluso tras soft delete', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => binPickingTemplate(),
    ]);

    $bin = app(CreateStoreBin::class)->handle($zone, ['segments' => binPickingSegments()]);

    expect(fn () => app(CreateStoreBin::class)->handle($zone, [
        'segments' => binPickingSegments(),
    ]))->toThrow(ValidationException::class);

    $bin->delete();

    expect(fn () => app(CreateStoreBin::class)->handle($zone, [
        'segments' => binPickingSegments(),
    ]))->toThrow(ValidationException::class);
});

it('permite el mismo código de hueco en otro almacén de la misma company', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $storeA = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $company->id]);

    $zoneA = app(CreateStoreZone::class)->handle($storeA, [
        'code' => 'PCK',
        'name' => 'Picking A',
        'template' => binPickingTemplate(),
    ]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => binPickingTemplate(),
    ]);

    $binA = app(CreateStoreBin::class)->handle($zoneA, ['segments' => binPickingSegments()]);
    $binB = app(CreateStoreBin::class)->handle($zoneB, ['segments' => binPickingSegments()]);

    expect($binA->code)->toBe('PCK-A-03-02-B')
        ->and($binB->code)->toBe('PCK-A-03-02-B')
        ->and($binA->store_id)->not->toBe($binB->store_id);
});

it('rechaza persistir un hueco si el almacén no tiene mapa', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => binPickingTemplate(),
    ]);

    $store->update(['has_map' => false]);

    expect(fn () => app(CreateStoreBin::class)->handle($zone->fresh(), [
        'segments' => binPickingSegments(),
    ]))->toThrow(ValidationException::class);

    expect(StoreBin::query()->count())->toBe(0);
});

it('persiste un código D4 de 84 caracteres y lo mantiene unique en el almacén', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);

    $zoneCode = 'ABCDEFGHIJKLMNOP';
    $segment = '1234567890ABCDEF';
    $code = implode('-', [$zoneCode, $segment, $segment, $segment, $segment]);

    expect(strlen($zoneCode))->toBe(16)
        ->and(strlen($segment))->toBe(16)
        ->and(strlen($code))->toBe(84);

    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => $zoneCode,
        'name' => 'Picking máximo',
        'template' => binPickingTemplate(),
    ]);

    $segments = [
        'aisle' => $segment,
        'rack' => $segment,
        'level' => $segment,
        'slot' => $segment,
    ];

    $bin = app(CreateStoreBin::class)->handle($zone, ['segments' => $segments]);

    expect($bin->code)->toBe($code)
        ->and(strlen($bin->code))->toBe(84)
        ->and(StoreBin::query()->whereKey($bin->id)->value('code'))->toBe($code);

    expect(fn () => app(CreateStoreBin::class)->handle($zone, [
        'segments' => $segments,
    ]))->toThrow(ValidationException::class);
});

it('company A no persiste ni lee un hueco de company B', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => binPickingTemplate(),
    ]);
    $binB = app(CreateStoreBin::class)->handle($zoneB, ['segments' => binPickingSegments()]);

    actingStoresUser($companyA);

    expect(fn () => app(CreateStoreBin::class)->handle(
        StoreZone::withoutGlobalScopes()->findOrFail($zoneB->id),
        ['segments' => binPickingSegments('A')],
    ))->toThrow(ValidationException::class);

    expect(StoreBin::query()->whereKey($binB->id)->exists())->toBeFalse()
        ->and(StoreBin::withoutGlobalScopes()->whereKey($binB->id)->exists())->toBeTrue()
        ->and(StoreBin::query()->count())->toBe(0);
});
