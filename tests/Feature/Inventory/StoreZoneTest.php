<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Models\Store;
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
function pickingTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['aisle', 'rack', 'level', 'slot'],
    ];
}

/**
 * @return array{separator: string, segments: list<string>}
 */
function campaTemplate(): array
{
    return [
        'separator' => '-',
        'segments' => ['slot'],
    ];
}

it('crea store_zones con tenant, unique de código y plantilla JSON', function () {
    expect(Schema::hasTable('store_zones'))->toBeTrue()
        ->and(Schema::hasColumns('store_zones', [
            'company_id',
            'store_id',
            'code',
            'name',
            'template',
            'created_by',
            'updated_by',
            'deleted_at',
        ]))->toBeTrue();
});

it('persiste dos zonas del mismo almacén con plantillas distintas', function () {
    $company = Company::factory()->create();
    $user = actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);

    $picking = app(CreateStoreZone::class)->handle($store, [
        'code' => 'pck',
        'name' => 'Picking',
        'template' => pickingTemplate(),
    ]);
    $campa = app(CreateStoreZone::class)->handle($store, [
        'code' => 'CMP',
        'name' => 'Campa',
        'template' => campaTemplate(),
    ]);

    expect($picking->code)->toBe('PCK')
        ->and($picking->template)->toBe(pickingTemplate())
        ->and($campa->code)->toBe('CMP')
        ->and($campa->template)->toBe(campaTemplate())
        ->and($picking->company_id)->toBe($company->id)
        ->and($picking->created_by)->toBe($user->id)
        ->and($picking->updated_by)->toBe($user->id);
});

it('rechaza un código de zona duplicado aunque la zona previa esté eliminada', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);

    $zone = app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => pickingTemplate(),
    ]);

    expect(fn () => app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Otra',
        'template' => campaTemplate(),
    ]))->toThrow(ValidationException::class);

    $zone->delete();

    expect(fn () => app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Reciclada',
        'template' => pickingTemplate(),
    ]))->toThrow(ValidationException::class);
});

it('rechaza persistir una zona si el almacén no tiene mapa', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->create(['company_id' => $company->id]);

    expect(fn () => app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => pickingTemplate(),
    ]))->toThrow(ValidationException::class);

    expect(StoreZone::query()->count())->toBe(0);
});

it('rechaza un código de zona inválido y no persiste la zona', function (string $code) {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);

    expect(fn () => app(CreateStoreZone::class)->handle($store, [
        'code' => $code,
        'name' => 'Picking',
        'template' => pickingTemplate(),
    ]))->toThrow(ValidationException::class);

    expect(StoreZone::query()->count())->toBe(0);
})->with([
    'guion' => ['PCK-1'],
    'diecisiete' => ['ABCDEFGHIJKLMNOPQ'],
]);

it('rechaza una plantilla con orden no canónico', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);
    $store = Store::factory()->hasMap()->create(['company_id' => $company->id]);

    expect(fn () => app(CreateStoreZone::class)->handle($store, [
        'code' => 'PCK',
        'name' => 'Picking',
        'template' => [
            'separator' => '-',
            'segments' => ['slot', 'aisle'],
        ],
    ]))->toThrow(ValidationException::class);
});

it('company A no persiste ni lee una zona de un almacén de company B', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    actingStoresUser($companyB);
    $storeB = Store::factory()->hasMap()->create(['company_id' => $companyB->id]);
    $zoneB = app(CreateStoreZone::class)->handle($storeB, [
        'code' => 'PCK',
        'name' => 'Picking B',
        'template' => pickingTemplate(),
    ]);

    actingStoresUser($companyA);

    expect(fn () => app(CreateStoreZone::class)->handle(
        Store::withoutGlobalScopes()->findOrFail($storeB->id),
        [
            'code' => 'NEW',
            'name' => 'Intrusa',
            'template' => campaTemplate(),
        ],
    ))->toThrow(ValidationException::class);

    expect(StoreZone::query()->whereKey($zoneB->id)->exists())->toBeFalse()
        ->and(StoreZone::withoutGlobalScopes()->whereKey($zoneB->id)->exists())->toBeTrue()
        ->and(StoreZone::query()->count())->toBe(0);
});
