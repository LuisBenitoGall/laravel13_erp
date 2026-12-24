<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Actions\UpdateStoreBinStatus;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('desactiva un hueco y conserva el código unique', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);
    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => [
            'separator' => '-',
            'segments' => ['aisle', 'rack', 'level', 'slot'],
        ],
    ]);
    $bin = app(CreateStoreBin::class)->handle($zone, [
        'segments' => ['aisle' => 'A', 'rack' => '03', 'level' => '02', 'slot' => 'B'],
    ]);

    $updated = app(UpdateStoreBinStatus::class)->handle($bin, StoreBinStatus::Inactive);

    expect($updated->status)->toBe(StoreBinStatus::Inactive)
        ->and($updated->code)->toBe('PCK-A-03-02-B')
        ->and($updated->updated_by)->toBe($user->id);

    expect(fn () => app(CreateStoreBin::class)->handle($zone, [
        'segments' => ['aisle' => 'A', 'rack' => '03', 'level' => '02', 'slot' => 'B'],
    ]))->toThrow(ValidationException::class);
});

it('company A no cambia el status de un hueco de company B', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => [
            'separator' => '-',
            'segments' => ['slot'],
        ],
    ]);
    $binB = app(CreateStoreBin::class)->handle($zoneB, ['segments' => ['slot' => 'Z1']]);

    actingStoresUser($companyA);

    expect(fn () => app(UpdateStoreBinStatus::class)->handle(
        StoreBin::withoutGlobalScopes()->findOrFail($binB->id),
        StoreBinStatus::Inactive,
    ))->toThrow(ValidationException::class);

    expect(StoreBin::withoutGlobalScopes()->whereKey($binB->id)->first()?->status)
        ->toBe(StoreBinStatus::Active);
});
