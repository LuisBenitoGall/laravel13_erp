<?php

use App\Domains\Admin\Enums\ModuleStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Module;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function tariffPremiumReadyProduct(Company $company, bool $withPrice = true, bool $active = true): Product
{
    $factory = Product::factory()->for($company);
    $product = $active ? $factory->active()->create() : $factory->create();

    if ($withPrice) {
        ProductPrice::factory()->forProduct($product)->current()->create();
    }

    return $product;
}

it('expone rutas Premium de tarifa y PUT premium-rates', function () {
    expect(Route::has('products.tariffs.premium-products.options'))->toBeTrue()
        ->and(Route::has('products.tariffs.premium-products.store'))->toBeTrue()
        ->and(Route::has('products.premium-rates.update'))->toBeTrue();
});

it('happy path tab tarifa y Precios; % igual borra; 0%; sin PVP rechazado', function () {
    $company = Company::factory()->create();
    actingTariffsUser($company);

    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '20.0000',
    ]);
    $product = tariffPremiumReadyProduct($company);

    $this->get(route('products.tariffs.edit', $tariff))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Tariffs/Edit')
            ->has('premium_products')
            ->where('can.update', true));

    $this->post(route('products.tariffs.premium-products.store', $tariff), [
        'product_id' => $product->id,
        'discount_rate' => '10',
    ])->assertRedirect();

    $row = TariffProductExclusion::query()
        ->where('tariff_id', $tariff->id)
        ->where('product_id', $product->id)
        ->firstOrFail();

    expect((string) $row->discount_rate)->toBe('10.0000');

    $this->get(route('products.tariffs.premium-products.options', $tariff))
        ->assertOk()
        ->assertJsonMissing(['id' => $product->id]);

    $this->put(route('products.tariffs.premium-products.update', [$tariff, $row]), [
        'discount_rate' => '0',
    ])->assertRedirect();

    expect((string) $row->fresh()->discount_rate)->toBe('0.0000');

    actingCatalogueUser($company);

    $this->put(route('products.premium-rates.update', $product), [
        'tariffs' => [
            ['tariff_id' => $tariff->id, 'discount_rate' => '20'],
        ],
        'profit_margins' => [],
    ])->assertRedirect();

    expect(TariffProductExclusion::query()->where('tariff_id', $tariff->id)->where('product_id', $product->id)->exists())->toBeFalse();

    actingTariffsUser($company);
    $this->post(route('products.tariffs.premium-products.store', $tariff), [
        'product_id' => $product->id,
        'discount_rate' => '10',
    ])->assertRedirect();

    actingCatalogueUser($company);
    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '1.0000',
        'base_sale_price' => '2.000',
    ])->assertRedirect();
    expect((string) TariffProductExclusion::query()->where('tariff_id', $tariff->id)->where('product_id', $product->id)->value('discount_rate'))->toBe('10.0000');

    actingTariffsUser($company);
    $noPrice = tariffPremiumReadyProduct($company, withPrice: false);
    $this->from(route('products.tariffs.edit', $tariff))
        ->post(route('products.tariffs.premium-products.store', $tariff), [
            'product_id' => $noPrice->id,
            'discount_rate' => '5',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors(['product_id']);
});

it('403 sin tariffs.update y R-TEN-05 cruzado', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    actingTariffsUser($companyA, ['products.access', 'tariffs.view']);

    $tariffA = Tariff::factory()->create(['company_id' => $companyA->id, 'discount_rate' => '10.0000']);
    $productA = tariffPremiumReadyProduct($companyA);

    $this->post(route('products.tariffs.premium-products.store', $tariffA), [
        'product_id' => $productA->id,
        'discount_rate' => '4',
    ])->assertForbidden();

    actingTariffsUser($companyA);
    $this->post(route('products.tariffs.premium-products.store', $tariffA), [
        'product_id' => $productA->id,
        'discount_rate' => '4',
    ])->assertRedirect();

    $rowA = TariffProductExclusion::query()->where('product_id', $productA->id)->firstOrFail();

    $tariffB = Tariff::factory()->create(['company_id' => $companyB->id, 'discount_rate' => '12.0000']);
    $productB = tariffPremiumReadyProduct($companyB);
    $rowB = TariffProductExclusion::factory()->create([
        'company_id' => $companyB->id,
        'tariff_id' => $tariffB->id,
        'product_id' => $productB->id,
        'discount_rate' => '3.0000',
    ]);

    actingTariffsUser($companyA);

    $this->get(route('products.tariffs.edit', $tariffB))->assertNotFound();
    $this->post(route('products.tariffs.premium-products.store', $tariffB), [
        'product_id' => $productB->id,
        'discount_rate' => '1',
    ])->assertNotFound();
    $this->put(route('products.tariffs.premium-products.update', [$tariffA, $rowB]), [
        'discount_rate' => '1',
    ])->assertNotFound();
    $this->delete(route('products.tariffs.premium-products.destroy', [$tariffA, $rowB]))->assertNotFound();

    expect($rowA->fresh()->discount_rate)->toBe('4.0000')
        ->and($rowB->fresh()->discount_rate)->toBe('3.0000');
});

it('V-21 cubre options Premium de tarifa', function () {
    $company = Company::factory()->create();
    $user = actingTariffsUser($company);
    $tariff = Tariff::factory()->create(['company_id' => $company->id]);

    $this->get(route('products.tariffs.premium-products.options', $tariff))->assertOk();

    $user->revokePermissionTo('tariffs.update');
    $user->unsetRelation('permissions');
    $this->get(route('products.tariffs.premium-products.options', $tariff))->assertForbidden();

    $user->givePermissionTo(Permission::findOrCreate('tariffs.update'));
    $user->unsetRelation('permissions');

    Module::query()->where('slug', 'products')->update(['status' => ModuleStatus::Inactive]);
    $this->get(route('products.tariffs.premium-products.options', $tariff))->assertForbidden();
});

it('Edit maestro tiene tab Premium y no hay replicar ni pricing en CC maestro', function () {
    $editTariff = File::get(resource_path('js/Pages/Catalog/Tariffs/Edit.tsx'));
    $editMargin = File::get(resource_path('js/Pages/Catalog/ProfitMargins/Edit.tsx'));
    $createTariff = File::get(resource_path('js/Pages/Catalog/Tariffs/Create.tsx'));
    $panel = File::get(resource_path('js/Pages/Catalog/Products/components/ProductPricesPanel.tsx'));
    $premiumPanel = File::get(resource_path('js/Pages/Catalog/components/PremiumProductsPanel.tsx'));
    $worksiteEdit = File::get(resource_path('js/Pages/Admin/Worksites/Edit.tsx'));

    expect($editTariff)->toContain("labelKey: 'productos_premium'")
        ->and($editTariff)->toContain('RecordEditLayout')
        ->and($editTariff)->toContain("labelKey: 'anadir_producto_premium'")
        ->and($editMargin)->toContain("labelKey: 'productos_premium'")
        ->and($editMargin)->toContain("labelKey: 'anadir_producto_premium'")
        ->and($premiumPanel)->not->toContain('anadir_producto_premium')
        ->and($premiumPanel)->toContain('text-center font-medium')
        ->and($premiumPanel)->toContain('bg-brand text-white')
        ->and($premiumPanel)->toContain('bg-red-100 text-red-700')
        ->and($createTariff)->not->toContain('RecordEditLayout')
        ->and($editTariff)->not->toContain('replicar')
        ->and($panel)->toContain('product-premium-rates-panel')
        ->and($panel)->toContain('bg-amber-100')
        ->and(File::get(resource_path('js/Pages/Catalog/Products/Edit.tsx')))->toContain('/premium-rates')
        ->and($worksiteEdit)->not->toContain('WorksiteTariffsPanel')
        ->and($worksiteEdit)->not->toContain('premium-products');
});
