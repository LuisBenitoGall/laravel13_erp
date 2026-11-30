<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone rutas status, bulk-status y bulk-delete', function () {
    expect(Route::has('products.status'))->toBeTrue()
        ->and(Route::has('products.bulk-status'))->toBeTrue()
        ->and(Route::has('products.bulk-delete'))->toBeTrue();
});

it('toggle status de fila activa y desactiva', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create([
        'company_id' => $company->id,
        'status' => ProductStatus::Inactive,
    ]);

    $this->patchJson(route('products.status', $product), [
        'status' => ProductStatus::Active->value,
    ])
        ->assertOk()
        ->assertJsonPath('status', 'active');

    expect($product->fresh()->status)->toBe(ProductStatus::Active);

    $this->patchJson(route('products.status', $product), [
        'status' => ProductStatus::Inactive->value,
    ])
        ->assertOk()
        ->assertJsonPath('status', 'inactive');

    expect($product->fresh()->status)->toBe(ProductStatus::Inactive);
});

it('toggle status 403 sin update y aísla tenant', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $own = Product::factory()->create([
        'company_id' => $companyA->id,
        'status' => ProductStatus::Active,
    ]);
    $foreign = Product::factory()->create([
        'company_id' => $companyB->id,
        'status' => ProductStatus::Active,
    ]);

    actingCatalogueUser($companyA, [
        'products.access',
        'catalogue.view',
        'catalogue.viewAny',
    ]);

    $this->patchJson(route('products.status', $own), [
        'status' => ProductStatus::Inactive->value,
    ])->assertForbidden();

    expect($own->fresh()->status)->toBe(ProductStatus::Active);

    actingCatalogueUser($companyA);

    $this->patchJson(route('products.status', $foreign), [
        'status' => ProductStatus::Inactive->value,
    ])->assertNotFound();

    expect($foreign->fresh()->status)->toBe(ProductStatus::Active);
});

it('bulk status activa y desactiva productos de la company', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $a = Product::factory()->create([
        'company_id' => $company->id,
        'status' => ProductStatus::Inactive,
    ]);
    $b = Product::factory()->create([
        'company_id' => $company->id,
        'status' => ProductStatus::Inactive,
    ]);

    $this->post(route('products.bulk-status'), [
        'ids' => [$a->id, $b->id],
        'status' => ProductStatus::Active->value,
    ])->assertRedirect();

    expect($a->fresh()->status)->toBe(ProductStatus::Active)
        ->and($b->fresh()->status)->toBe(ProductStatus::Active);

    $this->post(route('products.bulk-status'), [
        'ids' => [$a->id],
        'status' => ProductStatus::Inactive->value,
    ])->assertRedirect();

    expect($a->fresh()->status)->toBe(ProductStatus::Inactive)
        ->and($b->fresh()->status)->toBe(ProductStatus::Active);
});

it('bulk delete soft-borra y no lista', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $a = Product::factory()->create(['company_id' => $company->id, 'name' => 'Keep']);
    $b = Product::factory()->create(['company_id' => $company->id, 'name' => 'Gone']);

    $this->post(route('products.bulk-delete'), [
        'ids' => [$b->id],
    ])->assertRedirect();

    expect(Product::query()->whereKey($b->id)->exists())->toBeFalse()
        ->and(Product::withTrashed()->whereKey($b->id)->exists())->toBeTrue()
        ->and(Product::query()->whereKey($a->id)->exists())->toBeTrue();

    $this->get(route('products.table'))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', 'Keep');
});

it('bulk fuera de perímetro no muta (R-TEN-05)', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $own = Product::factory()->create([
        'company_id' => $companyA->id,
        'status' => ProductStatus::Inactive,
    ]);
    $foreign = Product::factory()->create([
        'company_id' => $companyB->id,
        'status' => ProductStatus::Inactive,
        'name' => 'Foreign',
    ]);

    actingCatalogueUser($companyA);

    $this->post(route('products.bulk-status'), [
        'ids' => [$foreign->id],
        'status' => ProductStatus::Active->value,
    ])->assertNotFound();

    expect($foreign->fresh()->status)->toBe(ProductStatus::Inactive);

    $this->post(route('products.bulk-delete'), [
        'ids' => [$foreign->id],
    ])->assertNotFound();

    expect($foreign->fresh())->not->toBeNull()
        ->and($foreign->fresh()->trashed())->toBeFalse();

    actingCatalogueUser($companyA, [
        'products.access',
        'catalogue.view',
        'catalogue.viewAny',
    ]);

    $this->post(route('products.bulk-status'), [
        'ids' => [$own->id],
        'status' => ProductStatus::Active->value,
    ])->assertForbidden();

    expect($own->fresh()->status)->toBe(ProductStatus::Inactive);
});

it('Index Products cablea massActions, toggle y quick view', function () {
    $index = (string) file_get_contents(resource_path('js/Pages/Catalog/Products/Index.tsx'));
    $panel = (string) file_get_contents(resource_path('js/Components/Catalog/ProductQuickViewPanel.tsx'));

    expect($index)->toContain('massActions')
        ->and($index)->toContain('bulk-status')
        ->and($index)->toContain('bulk-delete')
        ->and($index)->toContain('const rowActions = useCallback')
        ->and($index)->toContain('toggle-status')
        ->and($index)->toContain('nameQuickViewFormatter')
        ->and($index)->toContain('ProductQuickViewPanel')
        ->and($index)->toContain('can_edit')
        ->and($panel)->toContain('onInteractOutside={preventDismiss}')
        ->and($panel)->toContain('onEscapeKeyDown={preventDismiss}')
        ->and($panel)->toContain('product-quick-view-close')
        ->and($panel)->toContain('product-quick-view-placeholder');
});
