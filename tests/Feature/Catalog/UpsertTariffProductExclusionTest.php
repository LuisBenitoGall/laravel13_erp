<?php

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Actions\UpsertTariffProductExclusion;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

require_once __DIR__.'/CatalogTesting.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    setPermissionsTeamId(null);
});

function premiumTariffProduct(Company $company, bool $withPrice = true, bool $active = true): Product
{
    $factory = Product::factory()->for($company);
    $product = $active ? $factory->active()->create() : $factory->create();

    if ($withPrice) {
        ProductPrice::factory()->forProduct($product)->current()->create();
    }

    return $product->fresh(['currentPrice']);
}

it('alta Premium tarifa persiste % distinto y 0', function () {
    $company = Company::factory()->create();
    actingTariffsUser($company);
    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '20.0000',
    ]);
    $product = premiumTariffProduct($company);

    $row = app(UpsertTariffProductExclusion::class)->handle($tariff, $product->id, '10');

    expect($row)->not->toBeNull()
        ->and($row->company_id)->toBe($company->id)
        ->and((string) $row->discount_rate)->toBe('10.0000');

    $zero = app(UpsertTariffProductExclusion::class)->handle($tariff, $product->id, '0');

    expect((string) $zero?->discount_rate)->toBe('0.0000');
});

it('% igual al maestro no deja fila viva', function () {
    $company = Company::factory()->create();
    actingTariffsUser($company);
    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '15.0000',
    ]);
    $product = premiumTariffProduct($company);

    app(UpsertTariffProductExclusion::class)->handle($tariff, $product->id, '8');
    $result = app(UpsertTariffProductExclusion::class)->handle($tariff, $product->id, '15.0000');

    expect($result)->toBeNull()
        ->and(TariffProductExclusion::query()->where('tariff_id', $tariff->id)->where('product_id', $product->id)->exists())->toBeFalse();
});

it('rechaza alta sin PVP o producto inactivo', function () {
    $company = Company::factory()->create();
    actingTariffsUser($company);
    $tariff = Tariff::factory()->create([
        'company_id' => $company->id,
        'discount_rate' => '20.0000',
    ]);

    $noPrice = premiumTariffProduct($company, withPrice: false);
    expect(fn () => app(UpsertTariffProductExclusion::class)->handle($tariff, $noPrice->id, '5'))
        ->toThrow(ValidationException::class);

    $inactive = premiumTariffProduct($company, withPrice: true, active: false);
    expect(fn () => app(UpsertTariffProductExclusion::class)->handle($tariff, $inactive->id, '5'))
        ->toThrow(ValidationException::class);
});

it('factory crea exclusión de la company', function () {
    $company = Company::factory()->create();
    actingTariffsUser($company);
    $tariff = Tariff::factory()->create(['company_id' => $company->id]);
    $product = premiumTariffProduct($company);

    $row = TariffProductExclusion::factory()->create([
        'company_id' => $company->id,
        'tariff_id' => $tariff->id,
        'product_id' => $product->id,
        'discount_rate' => '7.5000',
    ]);

    expect($row->company_id)->toBe($company->id)
        ->and($row->tariff_id)->toBe($tariff->id);
});
