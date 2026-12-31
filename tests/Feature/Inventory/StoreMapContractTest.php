<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Actions\EnableStoreMap;
use App\Domains\Inventory\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/InventoryTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('persiste stores.has_map en false por defecto', function () {
    expect(Schema::hasColumn('stores', 'has_map'))->toBeTrue();

    $company = Company::factory()->create();
    $store = Store::factory()->create(['company_id' => $company->id]);

    expect($store->has_map)->toBeFalse()
        ->and(Store::factory()->hasMap()->create(['company_id' => $company->id])->has_map)->toBeTrue();
});

it('EnableStoreMap enciende el mapa solo en un almacén de la company de sesión', function () {
    $company = Company::factory()->create();
    actingStoresUser($company);

    $store = Store::factory()->create(['company_id' => $company->id]);

    $enabled = app(EnableStoreMap::class)->handle($store);

    expect($enabled->has_map)->toBeTrue()
        ->and($store->fresh()->has_map)->toBeTrue();
});

it('EnableStoreMap rechaza un almacén de otra company', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingStoresUser($companyA);

    $foreign = Store::factory()->create(['company_id' => $companyB->id]);

    expect(fn () => app(EnableStoreMap::class)->handle($foreign))
        ->toThrow(ValidationException::class);

    expect(Store::withoutGlobalScopes()->whereKey($foreign->id)->value('has_map'))->toBeFalsy();
});

it('no expone canvas ni Functionality propia de huecos bajo stocks', function () {
    $stockRoutes = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'admin/stocks'))
        ->map(fn ($route) => $route->uri())
        ->values();

    expect($stockRoutes)->not->toBeEmpty()
        ->and($stockRoutes->every(fn (string $uri) => str_starts_with($uri, 'admin/stocks/stores') || str_starts_with($uri, 'admin/stocks/inventory') || str_starts_with($uri, 'admin/stocks/lots')))->toBeTrue()
        ->and($stockRoutes->contains(fn (string $uri) => str_contains($uri, 'canvas')))->toBeFalse()
        ->and(Route::has('stocks.stores.zones.bins.generate'))->toBeTrue()
        ->and(Route::has('stocks.stores.zones.bins.expand'))->toBeTrue()
        ->and(Route::has('stocks.store-zones.index'))->toBeFalse()
        ->and(Route::has('stocks.store-bins.index'))->toBeFalse()
        ->and(Route::has('stocks.zones.index'))->toBeFalse()
        ->and(Route::has('stocks.stores.zones.destroy'))->toBeFalse()
        ->and(Route::has('stocks.stores.zones.bins.destroy'))->toBeFalse()
        ->and(Route::has('stocks.stores.zones.bins.update'))->toBeFalse();
});
