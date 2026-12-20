<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Actions\UpsertProfitMarginProductExclusion;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function premiumMarginProduct(Company $company, bool $withPrice = true, bool $active = true): Product
{
    $factory = Product::factory()->for($company);
    $product = $active ? $factory->active()->create() : $factory->create();

    if ($withPrice) {
        ProductPrice::factory()->forProduct($product)->current()->create();
    }

    return $product->fresh(['currentPrice']);
}

it('alta Premium margen persiste % distinto y 0', function () {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '25.0000',
    ]);
    $product = premiumMarginProduct($company);

    $row = app(UpsertProfitMarginProductExclusion::class)->handle($margin, $product->id, '10');

    expect($row)->not->toBeNull()
        ->and($row->company_id)->toBe($company->id)
        ->and((string) $row->margin_rate)->toBe('10.0000');

    $zero = app(UpsertProfitMarginProductExclusion::class)->handle($margin, $product->id, '0');

    expect((string) $zero?->margin_rate)->toBe('0.0000');
});

it('% igual al maestro no deja fila viva de margen', function () {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '18.0000',
    ]);
    $product = premiumMarginProduct($company);

    app(UpsertProfitMarginProductExclusion::class)->handle($margin, $product->id, '9');
    $result = app(UpsertProfitMarginProductExclusion::class)->handle($margin, $product->id, '18');

    expect($result)->toBeNull()
        ->and(ProfitMarginProductExclusion::query()->where('profit_margin_id', $margin->id)->where('product_id', $product->id)->exists())->toBeFalse();
});

it('rechaza alta Premium margen sin PVP', function () {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);
    $margin = ProfitMargin::factory()->create([
        'company_id' => $company->id,
        'margin_rate' => '25.0000',
    ]);
    $noPrice = premiumMarginProduct($company, withPrice: false);

    expect(fn () => app(UpsertProfitMarginProductExclusion::class)->handle($margin, $noPrice->id, '5'))
        ->toThrow(ValidationException::class);
});

it('factory crea exclusión de margen de la company', function () {
    $company = Company::factory()->create();
    actingProfitMarginsUser($company);
    $margin = ProfitMargin::factory()->create(['company_id' => $company->id]);
    $product = premiumMarginProduct($company);

    $row = ProfitMarginProductExclusion::factory()->create([
        'company_id' => $company->id,
        'profit_margin_id' => $margin->id,
        'product_id' => $product->id,
        'margin_rate' => '7.5000',
    ]);

    expect($row->company_id)->toBe($company->id)
        ->and($row->profit_margin_id)->toBe($margin->id);
});
