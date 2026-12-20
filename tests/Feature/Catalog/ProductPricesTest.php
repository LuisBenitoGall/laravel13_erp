<?php

use App\Domains\Admin\Enums\CurrencyStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Currency;
use App\Domains\Catalog\Actions\RecordProductPrice;
use App\Domains\Catalog\Enums\ProductPriceStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

it('expone ruta products.prices.sync', function () {
    expect(Route::has('products.prices.sync'))->toBeTrue();
});

it('factory y migrate crean ProductPrice current', function () {
    $company = Company::factory()->create();
    $product = Product::factory()->create(['company_id' => $company->id]);

    $price = ProductPrice::factory()->forProduct($product)->current()->create([
        'reference_cost' => '12.3456',
        'base_sale_price' => '20.500',
    ]);

    expect($price->company_id)->toBe($company->id)
        ->and($price->status)->toBe(ProductPriceStatus::Current)
        ->and((string) $price->reference_cost)->toBe('12.3456')
        ->and((string) $price->base_sale_price)->toBe('20.500');
});

it('Product::prices y currentPrice resuelven vigente', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);

    ProductPrice::factory()->forProduct($product)->superseded()->create([
        'reference_cost' => '1.0000',
        'base_sale_price' => '2.000',
    ]);
    $current = ProductPrice::factory()->forProduct($product)->current()->create([
        'reference_cost' => '3.0000',
        'base_sale_price' => '4.000',
    ]);

    expect($product->prices()->count())->toBe(2)
        ->and($product->currentPrice?->id)->toBe($current->id)
        ->and($product->currentPrice?->status)->toBe(ProductPriceStatus::Current);
});

it('RecordProductPrice crea primera current y supersede en segunda', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $action = app(RecordProductPrice::class);

    $first = $action->handle($product, '10.5', '15.25');

    expect($first->status)->toBe(ProductPriceStatus::Current)
        ->and($first->company_id)->toBe($company->id)
        ->and((string) $first->reference_cost)->toBe('10.5000')
        ->and((string) $first->base_sale_price)->toBe('15.250')
        ->and($product->prices()->where('status', ProductPriceStatus::Current)->count())->toBe(1);

    $second = $action->handle($product, '11', '16');

    expect($first->fresh()->status)->toBe(ProductPriceStatus::Superseded)
        ->and($second->status)->toBe(ProductPriceStatus::Current)
        ->and($product->prices()->where('status', ProductPriceStatus::Current)->count())->toBe(1)
        ->and($product->prices()->count())->toBe(2);
});

it('serializa supersede+create con lockForUpdate y deja ≤1 current', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $action = app(RecordProductPrice::class);

    $action->handle($product, '1', '2');
    $action->handle($product, '3', '4');
    $action->handle($product, '5', '6');

    expect($product->prices()->where('status', ProductPriceStatus::Current)->count())->toBe(1)
        ->and($product->prices()->count())->toBe(3);

    $source = (string) file_get_contents(app_path('Domains/Catalog/Actions/RecordProductPrice.php'));
    expect($source)->toContain('lockForUpdate');
});

it('PUT prices sincroniza con catalogue.update', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '8.1',
        'base_sale_price' => '12.2',
    ])->assertRedirect();

    $current = $product->fresh()->currentPrice;
    expect($current)->not->toBeNull()
        ->and((string) $current->reference_cost)->toBe('8.1000')
        ->and((string) $current->base_sale_price)->toBe('12.200');

    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '9',
        'base_sale_price' => '13',
    ])->assertRedirect();

    expect($product->prices()->count())->toBe(2)
        ->and($product->prices()->where('status', ProductPriceStatus::Current)->count())->toBe(1);
});

it('rechaza importes negativos con 422', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->from(route('products.edit', $product))
        ->put(route('products.prices.sync', $product), [
            'reference_cost' => '-1',
            'base_sale_price' => '10',
        ])
        ->assertSessionHasErrors('reference_cost');

    $this->from(route('products.edit', $product))
        ->put(route('products.prices.sync', $product), [
            'reference_cost' => '1',
            'base_sale_price' => '-0.01',
        ])
        ->assertSessionHasErrors('base_sale_price');

    expect($product->prices()->count())->toBe(0);
});

it('acepta cero como importe válido', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '0',
        'base_sale_price' => '0',
    ])->assertRedirect();

    $current = $product->fresh()->currentPrice;
    expect($current)->not->toBeNull()
        ->and((string) $current->reference_cost)->toBe('0.0000')
        ->and((string) $current->base_sale_price)->toBe('0.000');
});

it('R-TEN-05 y 403 sin update en sync de precios', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $own = Product::factory()->create(['company_id' => $companyA->id]);
    $foreign = Product::factory()->create(['company_id' => $companyB->id]);

    actingCatalogueUser($companyA);

    $this->put(route('products.prices.sync', $foreign), [
        'reference_cost' => '1',
        'base_sale_price' => '2',
    ])->assertNotFound();

    expect($foreign->prices()->withoutGlobalScopes()->count())->toBe(0);

    actingCatalogueUser($companyA, [
        'products.access',
        'catalogue.view',
        'catalogue.viewAny',
    ]);

    $this->put(route('products.prices.sync', $own), [
        'reference_cost' => '1',
        'base_sale_price' => '2',
    ])->assertForbidden();

    expect($own->fresh()->prices()->count())->toBe(0);
});

it('persiste currency_id desde default company o null', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $product = Product::factory()->create(['company_id' => $company->id]);

    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '1',
        'base_sale_price' => '2',
        'currency_id' => 999999,
    ])->assertRedirect();

    expect($product->fresh()->currentPrice?->currency_id)->toBeNull();

    $eur = Currency::factory()->create([
        'code' => 'EUR',
        'symbol' => '€',
        'status' => CurrencyStatus::Active,
    ]);
    $company->currencies()->attach($eur->id, ['is_default' => true]);

    $this->put(route('products.prices.sync', $product), [
        'reference_cost' => '3',
        'base_sale_price' => '4',
        'currency_id' => 999999,
    ])->assertRedirect();

    expect($product->fresh()->currentPrice?->currency_id)->toBe($eur->id)
        ->and($product->prices()->where('status', ProductPriceStatus::Current)->count())->toBe(1);
});

it('Edit expone current_price, price_history, default_currency y UI', function () {
    $company = Company::factory()->create();
    actingCatalogueUser($company);

    $eur = Currency::factory()->create([
        'code' => 'EUR',
        'symbol' => '€',
        'status' => CurrencyStatus::Active,
    ]);
    $company->currencies()->attach($eur->id, ['is_default' => true]);

    $product = Product::factory()->create(['company_id' => $company->id]);
    app(RecordProductPrice::class)->handle($product, '5', '7.5');
    app(RecordProductPrice::class)->handle($product, '6', '8');

    $this->get(route('products.edit', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Products/Edit')
            ->has('current_price')
            ->has('price_history', 2)
            ->has('default_currency')
            ->where('current_price.status', 'current')
            ->where('current_price.reference_cost', '6.0000')
            ->where('current_price.currency.id', $eur->id)
            ->where('price_history.0.currency.id', $eur->id)
            ->where('price_history.0.currency.symbol', '€')
            ->where('default_currency.id', $eur->id)
            ->where('default_currency.symbol', '€')
            ->where('can.manage_prices', true)
            ->where('can.manage_premium', true)
            ->has('premium_tariffs')
            ->has('premium_profit_margins'));

    $companyWithoutCurrency = Company::factory()->create();
    actingCatalogueUser($companyWithoutCurrency);
    $productBare = Product::factory()->create(['company_id' => $companyWithoutCurrency->id]);

    $this->get(route('products.edit', $productBare))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Products/Edit')
            ->where('default_currency', null)
            ->where('premium_tariffs', [])
            ->where('premium_profit_margins', []));

    $edit = (string) file_get_contents(resource_path('js/Pages/Catalog/Products/Edit.tsx'));
    $panel = (string) file_get_contents(resource_path('js/Pages/Catalog/Products/components/ProductPricesPanel.tsx'));
    $inputGroup = (string) file_get_contents(resource_path('js/Components/Form/InputGroup.tsx'));
    $numberInput = (string) file_get_contents(resource_path('js/Components/Form/NumberInput.tsx'));

    expect($edit)->toContain("labelKey: 'precios'")
        ->and($edit)->toContain('ProductPricesPanel')
        ->and($edit)->toContain('/prices')
        ->and($edit)->toContain('defaultCurrency')
        ->and($panel)->toContain('product-prices-panel')
        ->and($panel)->toContain('product-prices-history')
        ->and($panel)->toContain('rounded-xl border border-slate-200 bg-white p-6')
        ->and($panel)->toContain('InputGroup')
        ->and($panel)->toContain('precios_moneda_default_aviso')
        ->and($panel)->toContain('max-w-xl')
        ->and($panel)->toContain('formatDecimal')
        ->and($panel)->toContain('formatDateTime')
        ->and($panel)->toContain("t('desde')")
        ->and($panel)->toContain("t('hasta')")
        ->and($panel)->toContain('precios_precio_actual')
        ->and($panel)->toContain('precio_coste_referencia')
        ->and($panel)->toContain('precio_venta_base')
        ->and($panel)->toContain('product-premium-rates-panel')
        ->and($panel)->toContain('product-premium-tariffs')
        ->and($panel)->toContain('product-premium-margins')
        ->and($panel)->toContain('bg-amber-100')
        ->and($panel)->not->toContain('md:grid-cols-2')
        ->and($panel)->not->toContain("t('fecha')")
        ->and($panel)->not->toContain('Coste de referencia')
        ->and($inputGroup)->toContain('max-w-xs')
        ->and($numberInput)->toContain('text-right');
});
