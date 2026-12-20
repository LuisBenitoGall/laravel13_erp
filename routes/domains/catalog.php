<?php

use App\Domains\Catalog\Http\Controllers\CategoryController;
use App\Domains\Catalog\Http\Controllers\FamilyController;
use App\Domains\Catalog\Http\Controllers\ProductController;
use App\Domains\Catalog\Http\Controllers\ProductDocController;
use App\Domains\Catalog\Http\Controllers\ProductImageController;
use App\Domains\Catalog\Http\Controllers\ProductPatternController;
use App\Domains\Catalog\Http\Controllers\ProductPremiumRateController;
use App\Domains\Catalog\Http\Controllers\ProfitMarginController;
use App\Domains\Catalog\Http\Controllers\ProfitMarginProductExclusionController;
use App\Domains\Catalog\Http\Controllers\TagController;
use App\Domains\Catalog\Http\Controllers\TariffController;
use App\Domains\Catalog\Http\Controllers\TariffProductExclusionController;
use Illuminate\Support\Facades\Route;

// Catalog — Module Optional `products` (V-21). URI final = /admin/products/*
// (prefix `admin` aplicado en bootstrap/app.php — R-URL-01).
Route::middleware(['auth', 'company', 'module:products'])
    ->prefix('products')
    ->name('products.')
    ->group(function () {
        // Static segments BEFORE {product}.
        Route::get('families/table', [FamilyController::class, 'table'])->name('families.table');
        Route::get('families', [FamilyController::class, 'index'])->name('families.index');
        Route::get('families/create', [FamilyController::class, 'create'])->name('families.create');
        Route::post('families', [FamilyController::class, 'store'])->name('families.store');
        Route::get('families/{family}/edit', [FamilyController::class, 'edit'])->name('families.edit');
        Route::put('families/{family}', [FamilyController::class, 'update'])->name('families.update');
        Route::delete('families/{family}', [FamilyController::class, 'destroy'])->name('families.destroy');

        Route::get('categories/table', [CategoryController::class, 'table'])->name('categories.table');
        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('tags/table', [TagController::class, 'table'])->name('tags.table');
        Route::get('tags', [TagController::class, 'index'])->name('tags.index');
        Route::get('tags/create', [TagController::class, 'create'])->name('tags.create');
        Route::post('tags', [TagController::class, 'store'])->name('tags.store');
        Route::post('tags/quick', [TagController::class, 'quickStore'])->name('tags.quick');
        Route::get('tags/{tag}/edit', [TagController::class, 'edit'])->name('tags.edit');
        Route::put('tags/{tag}', [TagController::class, 'update'])->name('tags.update');
        Route::delete('tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

        Route::get('tariffs/table', [TariffController::class, 'table'])->name('tariffs.table');
        Route::get('tariffs', [TariffController::class, 'index'])->name('tariffs.index');
        Route::get('tariffs/create', [TariffController::class, 'create'])->name('tariffs.create');
        Route::post('tariffs', [TariffController::class, 'store'])->name('tariffs.store');
        Route::get('tariffs/{tariff}/edit', [TariffController::class, 'edit'])->name('tariffs.edit');
        Route::put('tariffs/{tariff}', [TariffController::class, 'update'])->name('tariffs.update');
        Route::patch('tariffs/{tariff}/status', [TariffController::class, 'updateStatus'])->name('tariffs.status');
        Route::delete('tariffs/{tariff}', [TariffController::class, 'destroy'])->name('tariffs.destroy');
        Route::get('tariffs/{tariff}/premium-products/options', [TariffProductExclusionController::class, 'options'])->name('tariffs.premium-products.options');
        Route::get('tariffs/{tariff}/premium-products', [TariffProductExclusionController::class, 'index'])->name('tariffs.premium-products.index');
        Route::post('tariffs/{tariff}/premium-products', [TariffProductExclusionController::class, 'store'])->name('tariffs.premium-products.store');
        Route::put('tariffs/{tariff}/premium-products/{tariffProductExclusion}', [TariffProductExclusionController::class, 'update'])->name('tariffs.premium-products.update');
        Route::delete('tariffs/{tariff}/premium-products/{tariffProductExclusion}', [TariffProductExclusionController::class, 'destroy'])->name('tariffs.premium-products.destroy');

        Route::get('profit-margins/table', [ProfitMarginController::class, 'table'])->name('profit-margins.table');
        Route::get('profit-margins', [ProfitMarginController::class, 'index'])->name('profit-margins.index');
        Route::get('profit-margins/create', [ProfitMarginController::class, 'create'])->name('profit-margins.create');
        Route::post('profit-margins', [ProfitMarginController::class, 'store'])->name('profit-margins.store');
        Route::get('profit-margins/{profit_margin}/edit', [ProfitMarginController::class, 'edit'])->name('profit-margins.edit');
        Route::put('profit-margins/{profit_margin}', [ProfitMarginController::class, 'update'])->name('profit-margins.update');
        Route::patch('profit-margins/{profit_margin}/status', [ProfitMarginController::class, 'updateStatus'])->name('profit-margins.status');
        Route::delete('profit-margins/{profit_margin}', [ProfitMarginController::class, 'destroy'])->name('profit-margins.destroy');
        Route::get('profit-margins/{profit_margin}/premium-products/options', [ProfitMarginProductExclusionController::class, 'options'])->name('profit-margins.premium-products.options');
        Route::get('profit-margins/{profit_margin}/premium-products', [ProfitMarginProductExclusionController::class, 'index'])->name('profit-margins.premium-products.index');
        Route::post('profit-margins/{profit_margin}/premium-products', [ProfitMarginProductExclusionController::class, 'store'])->name('profit-margins.premium-products.store');
        Route::put('profit-margins/{profit_margin}/premium-products/{profitMarginProductExclusion}', [ProfitMarginProductExclusionController::class, 'update'])->name('profit-margins.premium-products.update');
        Route::delete('profit-margins/{profit_margin}/premium-products/{profitMarginProductExclusion}', [ProfitMarginProductExclusionController::class, 'destroy'])->name('profit-margins.premium-products.destroy');

        Route::get('patterns/table', [ProductPatternController::class, 'table'])->name('patterns.table');
        Route::get('patterns', [ProductPatternController::class, 'index'])->name('patterns.index');
        Route::get('patterns/create', [ProductPatternController::class, 'create'])->name('patterns.create');
        Route::post('patterns', [ProductPatternController::class, 'store'])->name('patterns.store');
        Route::get('patterns/{productPattern}/edit', [ProductPatternController::class, 'edit'])->name('patterns.edit');
        Route::put('patterns/{productPattern}', [ProductPatternController::class, 'update'])->name('patterns.update');
        Route::delete('patterns/{productPattern}', [ProductPatternController::class, 'destroy'])->name('patterns.destroy');

        Route::get('table', [ProductController::class, 'table'])->name('table');
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::post('bulk-status', [ProductController::class, 'bulkStatus'])->name('bulk-status');
        Route::post('bulk-delete', [ProductController::class, 'bulkDelete'])->name('bulk-delete');
        Route::get('{product}/quick', [ProductController::class, 'quick'])->name('quick');
        Route::patch('{product}/status', [ProductController::class, 'updateStatus'])->name('status');
        Route::get('{product}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::put('{product}', [ProductController::class, 'update'])->name('update');
        Route::put('{product}/units', [ProductController::class, 'syncUnits'])->name('units.sync');
        Route::put('{product}/prices', [ProductController::class, 'recordPrice'])->name('prices.sync');
        Route::put('{product}/premium-rates', [ProductPremiumRateController::class, 'update'])->name('premium-rates.update');
        Route::delete('{product}', [ProductController::class, 'destroy'])->name('destroy');

        Route::post('{product}/images', [ProductImageController::class, 'store'])->name('images.store');
        Route::get('{product}/images/{productImage}/file', [ProductImageController::class, 'file'])->name('images.file');
        Route::delete('{product}/images/{productImage}', [ProductImageController::class, 'destroy'])->name('images.destroy');
        Route::post('{product}/images/{productImage}/featured', [ProductImageController::class, 'markFeatured'])->name('images.featured');
        Route::patch('{product}/images/{productImage}/public', [ProductImageController::class, 'updatePublic'])->name('images.public');

        Route::post('{product}/docs', [ProductDocController::class, 'store'])->name('docs.store');
        Route::get('{product}/docs/{productDoc}/download', [ProductDocController::class, 'download'])->name('docs.download');
        Route::delete('{product}/docs/{productDoc}', [ProductDocController::class, 'destroy'])->name('docs.destroy');
        Route::patch('{product}/docs/{productDoc}/public', [ProductDocController::class, 'updatePublic'])->name('docs.public');
    });
