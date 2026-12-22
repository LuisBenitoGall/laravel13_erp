<?php

use App\Domains\Inventory\Http\Controllers\StoreController;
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

        Route::get('stores/table', [StoreController::class, 'table'])->name('stores.table');
        Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
        Route::get('stores/create', [StoreController::class, 'create'])->name('stores.create');
        Route::post('stores', [StoreController::class, 'store'])->name('stores.store');
        Route::get('stores/{store}/edit', [StoreController::class, 'edit'])->name('stores.edit');
        Route::put('stores/{store}', [StoreController::class, 'update'])->name('stores.update');
        Route::patch('stores/{store}/status', [StoreController::class, 'updateStatus'])->name('stores.status');
        Route::patch('stores/{store}/featured', [StoreController::class, 'markFeatured'])->name('stores.featured');
        Route::delete('stores/{store}', [StoreController::class, 'destroy'])->name('stores.destroy');
    });
