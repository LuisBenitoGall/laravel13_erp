<?php

use App\Domains\Inventory\Http\Controllers\InventoryController;
use App\Domains\Inventory\Http\Controllers\LotController;
use App\Domains\Inventory\Http\Controllers\StoreBinController;
use App\Domains\Inventory\Http\Controllers\StoreController;
use App\Domains\Inventory\Http\Controllers\StoreStockController;
use App\Domains\Inventory\Http\Controllers\StoreZoneController;
use Illuminate\Support\Facades\Route;

// Inventory — Module Optional `stocks` (V-21). URI final = /admin/stocks/*
// (prefix `admin` aplicado en bootstrap/app.php — R-URL-01).
Route::middleware(['auth', 'company', 'module:stocks'])
    ->prefix('stocks')
    ->name('stocks.')
    ->group(function () {
        Route::get('stores/geo/countries', [StoreController::class, 'countryOptions'])
            ->name('stores.geo.countries');
        Route::get('stores/geo/countries/{country}/provinces', [StoreController::class, 'provinceOptions'])
            ->name('stores.geo.provinces');
        Route::get('stores/geo/provinces/{province}/towns', [StoreController::class, 'townOptions'])
            ->name('stores.geo.towns');

        Route::get('inventory/table', [InventoryController::class, 'table'])->name('inventory.table');
        Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        Route::get('inventory/products/search', [InventoryController::class, 'searchProducts'])->name('inventory.products.search');
        Route::get('inventory/products/{product}/stores', [InventoryController::class, 'productStores'])->name('inventory.products.stores');
        Route::get('inventory/products/{product}/lots', [InventoryController::class, 'productLots'])->name('inventory.products.lots');

        Route::get('lots/table', [LotController::class, 'table'])->name('lots.table');
        Route::get('lots/create', [LotController::class, 'create'])->name('lots.create');
        Route::get('lots/products/{product}/lots', [LotController::class, 'productLots'])->name('lots.products.lots');
        Route::get('lots/{lot}/history/table', [LotController::class, 'historyTable'])->name('lots.history.table');
        Route::get('lots/{lot}/history', [LotController::class, 'history'])->name('lots.history');
        Route::get('lots', [LotController::class, 'index'])->name('lots.index');
        Route::post('lots', [LotController::class, 'store'])->name('lots.store');
        Route::delete('lots/{lot}', [LotController::class, 'destroy'])->name('lots.destroy');
        Route::get('inventory/stores/{store}/bins', [InventoryController::class, 'bins'])->name('inventory.bins');
        Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/{product}/history/table', [InventoryController::class, 'historyTable'])->name('inventory.history.table');
        Route::get('inventory/{product}/history', [InventoryController::class, 'history'])->name('inventory.history');
        Route::get('inventory/{product}/{store}/table', [InventoryController::class, 'showTable'])->name('inventory.show.table');
        Route::get('inventory/{product}/{store}', [InventoryController::class, 'show'])->name('inventory.show');

        Route::get('stores/{store}/stock/table', [StoreStockController::class, 'table'])->name('stores.stock.table');

        Route::get('stores/table', [StoreController::class, 'table'])->name('stores.table');
        Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
        Route::get('stores/create', [StoreController::class, 'create'])->name('stores.create');
        Route::post('stores', [StoreController::class, 'store'])->name('stores.store');
        Route::get('stores/{store}/edit', [StoreController::class, 'edit'])->name('stores.edit');
        Route::put('stores/{store}', [StoreController::class, 'update'])->name('stores.update');
        Route::patch('stores/{store}/status', [StoreController::class, 'updateStatus'])->name('stores.status');
        Route::patch('stores/{store}/featured', [StoreController::class, 'markFeatured'])->name('stores.featured');
        Route::patch('stores/{store}/map', [StoreController::class, 'enableMap'])->name('stores.map.enable');
        Route::delete('stores/{store}', [StoreController::class, 'destroy'])->name('stores.destroy');

        Route::scopeBindings()
            ->prefix('stores/{store}/zones')
            ->name('stores.zones.')
            ->group(function () {
                Route::get('table', [StoreZoneController::class, 'table'])->name('table');
                Route::post('/', [StoreZoneController::class, 'store'])->name('store');
                Route::put('{zone}', [StoreZoneController::class, 'update'])->name('update');

                Route::scopeBindings()
                    ->prefix('{zone}/bins')
                    ->name('bins.')
                    ->group(function () {
                        Route::get('table', [StoreBinController::class, 'table'])->name('table');
                        Route::post('generate/preview', [StoreBinController::class, 'previewGenerate'])->name('generate.preview');
                        Route::post('generate', [StoreBinController::class, 'generate'])->name('generate');
                        Route::post('expand/preview', [StoreBinController::class, 'previewExpand'])->name('expand.preview');
                        Route::post('expand', [StoreBinController::class, 'expand'])->name('expand');
                        Route::get('/', [StoreBinController::class, 'index'])->name('index');
                        Route::post('/', [StoreBinController::class, 'store'])->name('store');
                        Route::patch('{bin}/status', [StoreBinController::class, 'updateStatus'])->name('status');
                    });
            });
    });
