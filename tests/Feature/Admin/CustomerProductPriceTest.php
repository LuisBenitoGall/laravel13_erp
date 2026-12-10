<?php

use App\Domains\Admin\Actions\AssignCustomerProviderTariff;
use App\Domains\Admin\Actions\CreateCustomerProductPrice;
use App\Domains\Admin\Actions\DeleteCustomerProductPrice;
use App\Domains\Admin\Actions\UpdateCustomerProductPrice;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CurrencyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Currency;
use App\Domains\Admin\Models\CustomerProductPrice;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Role;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\LookupCustomerProductPrice;
use App\Domains\Admin\Support\ResolveEffectiveCustomerPricing;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
    Role::findOrCreate(Role::SUPER_ADMIN);
});

function actingAgreedPriceUser(Company $company): User
{
    $user = User::factory()->create(['status' => true]);
    actingWithCompany($user, $company);

    return $user;
}

function makeCp(Company $provider, ?CustomerPricingMode $mode = null): CustomerProvider
{
    $customer = Company::factory()->create(['status' => CompanyStatus::Active]);

    $cp = CustomerProvider::factory()
        ->state(match ($mode) {
            CustomerPricingMode::Discount => [
                'pricing_mode' => CustomerPricingMode::None,
                'margin_rate' => null,
            ],
            default => [
                'pricing_mode' => CustomerPricingMode::None,
                'margin_rate' => null,
            ],
        })
        ->create([
            'provider_id' => $provider->id,
            'customer_id' => $customer->id,
        ]);

    if ($mode === CustomerPricingMode::Discount) {
        $tariff = Tariff::factory()->create([
            'company_id' => $provider->id,
            'discount_rate' => '10.0000',
            'status' => TariffStatus::Active,
        ]);
        app(AssignCustomerProviderTariff::class)->handle($cp, $tariff->id);
        $cp->refresh();
    }

    return $cp;
}

it('migración sin provider_id y factory crea pactado nivel cliente', function () {
    expect(Schema::hasColumn('customer_product_prices', 'provider_id'))->toBeFalse()
        ->and(Schema::hasColumn('customer_product_prices', 'currency_id'))->toBeFalse();

    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingAgreedPriceUser($company);
    $cp = makeCp($company);
    $product = Product::factory()->create(['company_id' => $company->id]);

    $row = CustomerProductPrice::factory()->create([
        'customer_provider_id' => $cp->id,
        'product_id' => $product->id,
        'worksite_id' => null,
        'price' => '99.500',
    ]);

    expect($row->worksite_id)->toBeNull()
        ->and((string) $row->price)->toBe('99.500')
        ->and($row->customerProvider->id)->toBe($cp->id)
        ->and($row->product->id)->toBe($product->id);
});

it('aísla CustomerProductPrice entre providers (R-TEN-05)', function () {
    $companyA = Company::factory()->create(['status' => CompanyStatus::Active]);
    $companyB = Company::factory()->create(['status' => CompanyStatus::Active]);
    $cpA = makeCp($companyA);
    $cpB = makeCp($companyB);
    $productA = Product::factory()->create(['company_id' => $companyA->id]);
    $productB = Product::factory()->create(['company_id' => $companyB->id]);

    $own = CustomerProductPrice::factory()->create([
        'customer_provider_id' => $cpA->id,
        'product_id' => $productA->id,
        'price' => '10.000',
    ]);
    $foreign = CustomerProductPrice::factory()->create([
        'customer_provider_id' => $cpB->id,
        'product_id' => $productB->id,
        'price' => '20.000',
    ]);

    actingAgreedPriceUser($companyA);

    expect(CustomerProductPrice::query()->whereKey($own->id)->exists())->toBeTrue()
        ->and(CustomerProductPrice::query()->whereKey($foreign->id)->exists())->toBeFalse()
        ->and(CustomerProductPrice::query()->withoutGlobalScopes()->whereKey($foreign->id)->exists())->toBeTrue();

    expect(fn () => app(CreateCustomerProductPrice::class)->handle($cpB, [
        'product_id' => $productB->id,
        'price' => '30',
    ]))->toThrow(ValidationException::class);
});

it('rechaza obra de otra company, duplicado null y Auditable en create/update', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    $user = actingAgreedPriceUser($company);
    $cp = makeCp($company);
    $product = Product::factory()->create(['company_id' => $company->id]);
    $foreignWorksite = Worksite::factory()->create([
        'company_id' => Company::factory()->create(['status' => CompanyStatus::Active])->id,
    ]);

    expect(fn () => app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $foreignWorksite->id,
        'price' => '12.5',
    ]))->toThrow(ValidationException::class);

    $created = app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'price' => '12.5',
    ]);

    expect($created->created_by)->toBe($user->id)
        ->and($created->worksite_id)->toBeNull()
        ->and((string) $created->price)->toBe('12.500');

    expect(fn () => app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'price' => '13',
    ]))->toThrow(ValidationException::class);

    $updated = app(UpdateCustomerProductPrice::class)->handle($created, [
        'price' => '14.25',
    ]);

    expect((string) $updated->price)->toBe('14.250')
        ->and($updated->updated_by)->toBe($user->id);

    $ws = Worksite::factory()->create(['company_id' => $company->id]);
    $byWorksite = app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '50',
    ]);
    expect($byWorksite->worksite_id)->toBe($ws->id);

    $otherCp = makeCp($company);
    $sharedWorksite = app(CreateCustomerProductPrice::class)->handle($otherCp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '51',
    ]);
    expect($sharedWorksite->worksite_id)->toBe($ws->id);

    app(DeleteCustomerProductPrice::class)->handle($byWorksite);
    expect(CustomerProductPrice::query()->whereKey($byWorksite->id)->exists())->toBeFalse()
        ->and(CustomerProductPrice::withTrashed()->whereKey($byWorksite->id)->exists())->toBeTrue();
});

it('permite recreate tras soft-delete del mismo alcance (null y con obra)', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingAgreedPriceUser($company);
    $cp = makeCp($company);
    $product = Product::factory()->create(['company_id' => $company->id]);
    $ws = Worksite::factory()->create(['company_id' => $company->id]);
    $lookup = app(LookupCustomerProductPrice::class);
    $create = app(CreateCustomerProductPrice::class);
    $delete = app(DeleteCustomerProductPrice::class);

    $customerLevel = $create->handle($cp, [
        'product_id' => $product->id,
        'price' => '10',
    ]);
    $customerLevelId = $customerLevel->id;

    expect(fn () => $create->handle($cp, [
        'product_id' => $product->id,
        'price' => '11',
    ]))->toThrow(ValidationException::class);

    $delete->handle($customerLevel);

    $recreatedCustomer = $create->handle($cp, [
        'product_id' => $product->id,
        'price' => '12.5',
    ]);
    expect($recreatedCustomer->id)->not->toBe($customerLevelId)
        ->and((string) $recreatedCustomer->price)->toBe('12.500')
        ->and(CustomerProductPrice::withTrashed()->whereKey($customerLevelId)->onlyTrashed()->exists())->toBeTrue();

    $foundCustomer = $lookup->handle($cp, $product, null);
    expect($foundCustomer)->not->toBeNull()
        ->and($foundCustomer['row']->id)->toBe($recreatedCustomer->id)
        ->and($foundCustomer['source'])->toBe('customer');

    $worksiteLevel = $create->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '20',
    ]);
    $worksiteLevelId = $worksiteLevel->id;

    expect(fn () => $create->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '21',
    ]))->toThrow(ValidationException::class);

    $delete->handle($worksiteLevel);

    $recreatedWorksite = $create->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '22.25',
    ]);
    expect($recreatedWorksite->id)->not->toBe($worksiteLevelId)
        ->and((string) $recreatedWorksite->price)->toBe('22.250');

    $foundWorksite = $lookup->handle($cp, $product, $ws);
    expect($foundWorksite)->not->toBeNull()
        ->and($foundWorksite['row']->id)->toBe($recreatedWorksite->id)
        ->and($foundWorksite['source'])->toBe('worksite')
        ->and($foundWorksite['row']->trashed())->toBeFalse();
});

it('LookupCustomerProductPrice prioriza obra, hace fallback y ausenta', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingAgreedPriceUser($company);
    $cp = makeCp($company);
    $product = Product::factory()->create(['company_id' => $company->id]);
    $ws = Worksite::factory()->create(['company_id' => $company->id]);
    $lookup = app(LookupCustomerProductPrice::class);

    expect($lookup->handle($cp, $product, $ws))->toBeNull();

    $customerLevel = app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'price' => '80',
    ]);
    $fallback = $lookup->handle($cp, $product, $ws);
    expect($fallback)->not->toBeNull()
        ->and($fallback['source'])->toBe('customer')
        ->and($fallback['row']->id)->toBe($customerLevel->id);

    $worksiteLevel = app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '70',
    ]);
    $priority = $lookup->handle($cp, $product, $ws);
    expect($priority['source'])->toBe('worksite')
        ->and($priority['row']->id)->toBe($worksiteLevel->id)
        ->and((string) $priority['row']->price)->toBe('70.000');

    $otherProduct = Product::factory()->create(['company_id' => $company->id]);
    expect($lookup->handle($cp, $otherProduct, $ws))->toBeNull();
});

it('moneda del pactado se lee del ProductPrice vigente', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingAgreedPriceUser($company);
    $cp = makeCp($company);
    $currency = Currency::factory()->create(['status' => CurrencyStatus::Active, 'code' => 'EUR']);
    $product = Product::factory()->create(['company_id' => $company->id]);
    ProductPrice::factory()->forProduct($product)->current()->create([
        'currency_id' => $currency->id,
        'base_sale_price' => '25.000',
    ]);

    $row = app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'price' => '22',
    ]);

    $product->load('currentPrice.currency');
    expect($product->currentPrice)->not->toBeNull()
        ->and($product->currentPrice?->currency_id)->toBe($currency->id)
        ->and($product->currentPrice?->currency?->code)->toBe('EUR')
        ->and(Schema::hasColumn('customer_product_prices', 'currency_id'))->toBeFalse()
        ->and((string) $row->price)->toBe('22.000');
});

it('suite acumulativa F1+F3: ficha del CP y pactado por obra coexisten', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    actingAgreedPriceUser($company);
    $cp = makeCp($company, CustomerPricingMode::Discount);
    $ws = Worksite::factory()->create(['company_id' => $company->id]);
    $product = Product::factory()->create(['company_id' => $company->id]);

    $effective = app(ResolveEffectiveCustomerPricing::class)->handle($cp);
    expect($effective['source'])->toBe('customer')
        ->and($effective['discount_rates'])->toBe(['10.0000']);

    app(CreateCustomerProductPrice::class)->handle($cp, [
        'product_id' => $product->id,
        'worksite_id' => $ws->id,
        'price' => '55.5',
    ]);

    $agreed = app(LookupCustomerProductPrice::class)->handle($cp, $product, $ws);
    expect($agreed['source'])->toBe('worksite')
        ->and((string) $agreed['row']->price)->toBe('55.500');

    // F4 orquestará: pactado pisa ficha; aquí solo coexistencia.
    expect($effective['mode'])->toBe(CustomerPricingMode::Discount);
});

it('no añade rutas Inertia de CRUD pactados', function () {
    $routes = collect(app('router')->getRoutes())->map(fn ($route) => $route->getName())->filter();

    expect($routes->contains(fn (?string $name) => is_string($name) && str_contains($name, 'agreed')))->toBeFalse()
        ->and($routes->contains(fn (?string $name) => is_string($name) && str_contains($name, 'customer-product-price')))->toBeFalse()
        ->and(file_exists(resource_path('js/Pages/Admin/Customers/AgreedPrices')))->toBeFalse();
});
