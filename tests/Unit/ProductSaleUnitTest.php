<?php

use App\Domains\Admin\Actions\SetDefaultUnit;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Support\ProductSaleUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('resuelve la preferida del producto si existe', function () {
    $company = Company::factory()->create();
    $product = Product::factory()->create(['company_id' => $company->id]);
    $preferred = Unit::factory()->create();
    Unit::factory()->create();
    app(SetDefaultUnit::class)->handle(Unit::factory()->create());

    $product->units()->attach($preferred->id, [
        'is_default' => true,
        'is_base' => true,
        'factor_to_base' => 1,
    ]);

    expect(ProductSaleUnit::resolve($product->fresh()->load('units'))->id)
        ->toBe($preferred->id);
});

it('cae a Unit is_default cuando no hay preferida', function () {
    $company = Company::factory()->create();
    $product = Product::factory()->create(['company_id' => $company->id]);
    $global = Unit::factory()->create();
    app(SetDefaultUnit::class)->handle($global);

    expect(ProductSaleUnit::resolve($product)->id)->toBe($global->id);
});

it('lanza si no hay preferida ni Unit default', function () {
    Unit::query()->update(['is_default' => false]);

    $company = Company::factory()->create();
    $product = Product::factory()->create(['company_id' => $company->id]);

    ProductSaleUnit::resolve($product);
})->throws(RuntimeException::class);
