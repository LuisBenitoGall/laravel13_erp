<?php

use App\Domains\Admin\Actions\AssignCustomerProviderProfitMargin;
use App\Domains\Admin\Actions\AssignCustomerProviderTariff;
use App\Domains\Admin\Actions\AssignWorksiteProviderTariff;
use App\Domains\Admin\Actions\CreateCustomerProductPrice;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CurrencyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\StartingSalePriceOrigin;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Currency;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\ResolveStartingSalePrice;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

function actingResolveUser(Company $company): User
{
    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);

    return $user;
}

/**
 * @param  string|null  $discountRate  % de la tarifa default del pool (ficha = un solo %)
 */
function makeResolveCp(
    Company $provider,
    CustomerPricingMode $mode = CustomerPricingMode::None,
    ?string $discountRate = null,
    ?string $marginRate = null,
): CustomerProvider {
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);

    $cp = CustomerProvider::factory()->create([
        'provider_id' => $provider->id,
        'customer_id' => $customer->id,
        'pricing_mode' => in_array($mode, [CustomerPricingMode::Discount, CustomerPricingMode::Margin], true)
            ? CustomerPricingMode::None
            : $mode,
    ]);

    if ($mode === CustomerPricingMode::Discount) {
        $tariff = Tariff::factory()->create([
            'company_id' => $provider->id,
            'discount_rate' => $discountRate ?? '10.0000',
            'status' => TariffStatus::Active,
        ]);
        app(AssignCustomerProviderTariff::class)->handle($cp, $tariff->id);
        $cp->refresh();
    }

    if ($mode === CustomerPricingMode::Margin) {
        $margin = ProfitMargin::factory()->create([
            'company_id' => $provider->id,
            'margin_rate' => $marginRate ?? '25.0000',
            'status' => ProfitMarginStatus::Active,
        ]);
        app(AssignCustomerProviderProfitMargin::class)->handle($cp, $margin->id);
        $cp->refresh();
    }

    return $cp;
}

function productWithPvp(Company $company, string $baseSale = '100.000', ?int $currencyId = null): Product
{
    $product = Product::factory()->create(['company_id' => $company->id]);
    ProductPrice::factory()->forProduct($product)->current()->create([
        'base_sale_price' => $baseSale,
        'currency_id' => $currencyId,
    ]);

    return $product->fresh(['currentPrice']);
}

it('pactado obra gana y no aplica ficha', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $cp = makeResolveCp($company, CustomerPricingMode::Discount);
    $ws = Worksite::factory()->create([
        'company_id' => $company->id,
        'status' => WorksiteStatus::Active,
    ]);
    $product = productWithPvp($company, '100.000');

    app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '77.123',
    ]);

    $result = app(ResolveStartingSalePrice::class)->handle($product, $cp, $ws);

    expect($result['resolved_price'])->toBe('77.123')
        ->and($result['origin'])->toBe(StartingSalePriceOrigin::AgreedWorksite)
        ->and($result['warning'])->toBeNull()
        ->and($result['breakdown']['agreed_price'])->toBe('77.123')
        ->and($result['breakdown']['discount_rates'])->toBeNull();
});

it('pactado nivel cliente gana; moneda del PVP', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $currency = Currency::factory()->create(['status' => CurrencyStatus::Active]);
    $cp = makeResolveCp($company, CustomerPricingMode::Margin, marginRate: '30.0000');
    $product = productWithPvp($company, '200.000', $currency->id);

    app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'price' => '150',
    ]);

    $result = app(ResolveStartingSalePrice::class)->handle($product, $cp, null);

    expect($result['resolved_price'])->toBe('150.000')
        ->and($result['origin'])->toBe(StartingSalePriceOrigin::AgreedCustomer)
        ->and($result['currency_id'])->toBe($currency->id);
});

it('ficha discount aplica % de tarifa default sobre PVP', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $cp = makeResolveCp($company, CustomerPricingMode::Discount, '10.0000');
    $product = productWithPvp($company, '100.000');

    $result = app(ResolveStartingSalePrice::class)->handle($product, $cp, null);

    expect($result['resolved_price'])->toBe('90.000')
        ->and($result['origin'])->toBe(StartingSalePriceOrigin::SheetDiscount)
        ->and($result['breakdown']['discount_rates'])->toBe(['10.0000'])
        ->and($result['breakdown']['sheet_source'])->toBe('customer');
});

it('Worksite sin tarifa CC cae a ficha CP; con default CC gana', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $cp = makeResolveCp($company, CustomerPricingMode::Discount, '10.0000');
    $ws = Worksite::factory()->create(['company_id' => $company->id]);
    $product = productWithPvp($company, '100.000');

    $withoutCcTariff = app(ResolveStartingSalePrice::class)->handle($product, $cp, $ws);
    $withoutWorksite = app(ResolveStartingSalePrice::class)->handle($product, $cp, null);

    expect($withoutCcTariff['resolved_price'])->toBe('90.000')
        ->and($withoutCcTariff['origin'])->toBe(StartingSalePriceOrigin::SheetDiscount)
        ->and($withoutCcTariff['breakdown']['sheet_source'])->toBe('customer')
        ->and($withoutCcTariff['breakdown']['discount_rates'])->toBe(['10.0000'])
        ->and($withoutCcTariff)->toBe($withoutWorksite);

    $wsTariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '25.0000',
        'status' => TariffStatus::Active,
    ]);
    app(AssignWorksiteProviderTariff::class)->handle($ws, $wsTariff->id);

    $withCcTariff = app(ResolveStartingSalePrice::class)->handle($product, $cp, $ws);

    expect($withCcTariff['resolved_price'])->toBe('75.000')
        ->and($withCcTariff['origin'])->toBe(StartingSalePriceOrigin::SheetDiscount)
        ->and($withCcTariff['breakdown']['sheet_source'])->toBe('worksite')
        ->and($withCcTariff['breakdown']['discount_rates'])->toBe(['25.0000']);
});

it('ficha margin calcula markup sobre PVP', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $cp = makeResolveCp($company, CustomerPricingMode::Margin, marginRate: '25.0000');
    $product = productWithPvp($company, '100.000');

    $result = app(ResolveStartingSalePrice::class)->handle($product, $cp, null);

    expect($result['resolved_price'])->toBe('125.000')
        ->and($result['origin'])->toBe(StartingSalePriceOrigin::SheetMargin)
        ->and($result['breakdown']['margin_rate'])->toBe('25.0000');
});

it('ficha none usa PVP vigente', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $cp = makeResolveCp($company, CustomerPricingMode::None);
    $product = productWithPvp($company, '42.125');

    $result = app(ResolveStartingSalePrice::class)->handle($product, $cp, null);

    expect($result['resolved_price'])->toBe('42.125')
        ->and($result['origin'])->toBe(StartingSalePriceOrigin::Pvp)
        ->and($result['warning'])->toBeNull();
});

it('sin PVP devuelve null + missing_pvp sin excepción', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $cp = makeResolveCp($company, CustomerPricingMode::Discount);
    $product = Product::factory()->create(['company_id' => $company->id]);

    $result = app(ResolveStartingSalePrice::class)->handle($product, $cp, null);

    expect($result['resolved_price'])->toBeNull()
        ->and($result['currency_id'])->toBeNull()
        ->and($result['origin'])->toBe(StartingSalePriceOrigin::MissingPvp)
        ->and($result['warning'])->toBe('missing_pvp')
        ->and($result['warning_message'])->toBe(__('producto_sin_precio'));
});

it('sin PVP corta en missing_pvp aunque exista pactado (orden D2)', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingResolveUser($company);
    $cp = makeResolveCp($company, CustomerPricingMode::None);
    $product = Product::factory()->create(['company_id' => $company->id]);

    app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'price' => '55.000',
    ]);

    $result = app(ResolveStartingSalePrice::class)->handle($product, $cp, null);

    expect($result['resolved_price'])->toBeNull()
        ->and($result['origin'])->toBe(StartingSalePriceOrigin::MissingPvp)
        ->and($result['warning'])->toBe('missing_pvp')
        ->and($result['breakdown']['agreed_price'])->toBeNull();
});

it('no añade UI ni rutas del motor', function () {
    $names = collect(app('router')->getRoutes())->map(fn ($r) => $r->getName())->filter();

    expect($names->contains(fn (?string $n) => is_string($n) && str_contains($n, 'resolve-starting')))->toBeFalse()
        ->and(File::isDirectory(resource_path('js/Pages/Admin/Pricing')))->toBeFalse()
        ->and(File::exists(app_path('Domains/Admin/Http/Controllers/ResolveStartingSalePriceController.php')))->toBeFalse();
});
