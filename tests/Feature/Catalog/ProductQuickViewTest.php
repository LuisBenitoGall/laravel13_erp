<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Family;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductImage;
use App\Domains\Catalog\Models\Tag;
use App\Domains\Catalog\Support\ProductQuickViewData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone ruta products.quick', function () {
    expect(Route::has('products.quick'))->toBeTrue();
});

it('ProductQuickViewData proyecta payload mínimo con can_edit', function () {
    $company = Company::factory()->create();
    $family = Family::factory()->create(['company_id' => $company->id, 'name' => 'madera']);
    $product = Product::factory()->create([
        'company_id' => $company->id,
        'name' => 'Silla',
        'family_id' => $family->id,
        'status' => ProductStatus::Active,
    ]);
    $category = Category::factory()->create(['company_id' => $company->id, 'name' => 'muebles']);
    $tag = Tag::factory()->create(['company_id' => $company->id, 'name' => 'nuevo']);
    $product->categories()->attach($category->id);
    $product->tags()->attach($tag->id);

    $payload = app(ProductQuickViewData::class)->build($product, true);

    expect($payload)
        ->toHaveKeys(['product', 'family', 'categories', 'tags', 'featured_url', 'can_edit'])
        ->and($payload['product'])->toMatchArray([
            'id' => $product->id,
            'name' => 'Silla',
        ])
        ->and($payload['family'])->toBe('madera')
        ->and($payload['categories'])->toBe(['muebles'])
        ->and($payload['tags'])->toBe(['nuevo'])
        ->and($payload['featured_url'])->toBeNull()
        ->and($payload['can_edit'])->toBeTrue();
});

it('quick autoriza view, can_edit, featured_url y aísla tenant', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $product = Product::factory()->create([
        'company_id' => $companyA->id,
        'name' => 'Local',
    ]);
    $image = ProductImage::factory()->create([
        'product_id' => $product->id,
        'company_id' => $companyA->id,
        'featured' => true,
    ]);
    $foreign = Product::factory()->create([
        'company_id' => $companyB->id,
        'name' => 'Ajeno',
    ]);

    actingCatalogueUser($companyA);

    $this->getJson(route('products.quick', $product))
        ->assertOk()
        ->assertJsonPath('product.name', 'Local')
        ->assertJsonPath('can_edit', true)
        ->assertJsonPath('featured_url', $image->url());

    actingCatalogueUser($companyA, [
        'products.access',
        'catalogue.view',
        'catalogue.viewAny',
    ]);

    $this->getJson(route('products.quick', $product))
        ->assertOk()
        ->assertJsonPath('can_edit', false)
        ->assertJsonPath('featured_url', $image->url());

    $this->getJson(route('products.quick', $foreign))->assertNotFound();
});

it('quick 403 sin permiso view', function () {
    $company = Company::factory()->create();
    $product = Product::factory()->create(['company_id' => $company->id]);

    actingCatalogueUser($company, ['products.access']);

    $this->getJson(route('products.quick', $product))->assertForbidden();
});
