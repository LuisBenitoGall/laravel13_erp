<?php

use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function marginPremiumReadyProduct(Company $company, bool $withPrice = true): Product
{
    $product = Product::factory()->for($company)->active()->create();

    if ($withPrice) {
        ProductPrice::factory()->forProduct($product)->current()->create();
    }

    return $product;
}

it('expone rutas Premium de margen', function () {
    expect(Route::has('products.profit-margins.premium-products.store'))->toBeTrue()
        ->and(Route::has('products.profit-margins.premium-products.options'))->toBeTrue();
});

it('happy path tab margen y Precios; % igual borra; 0%; sin PVP rechazado', function () {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);

    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '25.0000',
    ]);
    $product = marginPremiumReadyProduct($company);

    $this->get(route('products.profit-margins.edit', $margin))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/ProfitMargins/Edit')
            ->has('premium_products')
            ->where('can.update', true));

    $this->post(route('products.profit-margins.premium-products.store', $margin), [
        'product_id' => $product->id,
        'margin_rate' => '10',
    ])->assertRedirect();

    $row = ProfitMarginProductExclusion::query()
        ->where('profit_margin_id', $margin->id)
        ->where('product_id', $product->id)
        ->firstOrFail();

    expect((string) $row->margin_rate)->toBe('10.0000');

    $this->get(route('products.profit-margins.premium-products.options', $margin))
        ->assertOk()
        ->assertJsonMissing(['id' => $product->id]);

    $this->put(route('products.profit-margins.premium-products.update', [$margin, $row]), [
        'margin_rate' => '0',
    ])->assertRedirect();

    expect((string) $row->fresh()->margin_rate)->toBe('0.0000');

    actingCatalogueUser($company);

    $this->put(route('products.premium-rates.update', $product), [
        'tariffs' => [],
        'profit_margins' => [
            ['profit_margin_id' => $margin->id, 'margin_rate' => '25'],
        ],
    ])->assertRedirect();

    expect(ProfitMarginProductExclusion::query()->where('profit_margin_id', $margin->id)->where('product_id', $product->id)->exists())->toBeFalse();

    actingProfitMarginsUser($company);
    $this->post(route('products.profit-margins.premium-products.store', $margin), [
        'product_id' => $product->id,
        'margin_rate' => '10',
    ])->assertRedirect();

    actingCatalogueUser($company);
    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '1.0000',
        'base_sale_price' => '2.000',
    ])->assertRedirect();
    expect((string) ProfitMarginProductExclusion::query()->where('profit_margin_id', $margin->id)->where('product_id', $product->id)->value('margin_rate'))->toBe('10.0000');

    actingProfitMarginsUser($company);
    $noPrice = marginPremiumReadyProduct($company, withPrice: false);
    $this->from(route('products.profit-margins.edit', $margin))
        ->post(route('products.profit-margins.premium-products.store', $margin), [
            'product_id' => $noPrice->id,
            'margin_rate' => '5',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['product_id']);
});

it('403 sin profit-margins.update y R-TEN-05 cruzado', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingProfitMarginsUser($companyA, ['products.access', 'profit-margins.view']);

    $marginA = ProfitMargin::factory()->create(['company_id' => $companyA->id, 'margin_rate' => '20.0000']);
    $productA = marginPremiumReadyProduct($companyA);

    $this->post(route('products.profit-margins.premium-products.store', $marginA), [
        'product_id' => $productA->id,
        'margin_rate' => '5',
    ])->assertForbidden();

    actingProfitMarginsUser($companyA);
    $this->post(route('products.profit-margins.premium-products.store', $marginA), [
        'product_id' => $productA->id,
        'margin_rate' => '5',
    ])->assertRedirect();

    $rowA = ProfitMarginProductExclusion::query()->where('product_id', $productA->id)->firstOrFail();

    $marginB = ProfitMargin::factory()->create(['company_id' => $companyB->id, 'margin_rate' => '30.0000']);
    $productB = marginPremiumReadyProduct($companyB);
    $rowB = ProfitMarginProductExclusion::factory()->create([
        'company_id' => $companyB->id,
        'profit_margin_id' => $marginB->id,
        'product_id' => $productB->id,
        'margin_rate' => '8.0000',
    ]);

    actingProfitMarginsUser($companyA);

    $this->get(route('products.profit-margins.edit', $marginB))->assertNotFound();
    $this->post(route('products.profit-margins.premium-products.store', $marginB), [
        'product_id' => $productB->id,
        'margin_rate' => '1',
    ])->assertNotFound();
    $this->put(route('products.profit-margins.premium-products.update', [$marginA, $rowB]), [
        'margin_rate' => '1',
    ])->assertNotFound();
    $this->put(route('products.profit-margins.premium-products.update', [$marginB, $rowB]), [
        'margin_rate' => '1',
    ])->assertNotFound();
    $this->delete(route('products.profit-margins.premium-products.destroy', [$marginA, $rowB]))
        ->assertNotFound();

    expect($rowA->fresh()->margin_rate)->toBe('5.0000')
        ->and($rowB->fresh()->margin_rate)->toBe('8.0000');
});

it('403 Premium margen sin profit-margins.update', function () {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company, ['products.access', 'profit-margins.view']);
    $margin = ProfitMargin::factory()->create(['company_id' => $company->id, 'margin_rate' => '20.0000']);
    $product = marginPremiumReadyProduct($company);

    $this->post(route('products.profit-margins.premium-products.store', $margin), [
        'product_id' => $product->id,
        'margin_rate' => '5',
    ])->assertForbidden();
});

it('V-21 cubre options Premium de margen', function () {
    $company = Company::factory()->create();
    $user = actingProfitMarginsUser($company);
    $margin = ProfitMargin::factory()->create(['company_id' => $company->id]);

    $this->get(route('products.profit-margins.premium-products.options', $margin))->assertOk();

    $user->revokePermissionTo('profit-margins.update');
    $user->unsetRelation('permissions');
    $this->get(route('products.profit-margins.premium-products.options', $margin))->assertForbidden();

    $user->givePermissionTo(Permission::findOrCreate('profit-margins.update'));
    $user->unsetRelation('permissions');

    Module::query()->where('slug', 'products')->update(['status' => ModuleStatus::Inactive]);
    $this->get(route('products.profit-margins.premium-products.options', $margin))->assertForbidden();
});
