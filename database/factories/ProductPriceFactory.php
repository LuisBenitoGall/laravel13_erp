<?php

namespace Database\Factories;

use App\Domains\Catalog\Enums\ProductPriceStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductPrice> */
class ProductPriceFactory extends Factory
{
    protected $model = ProductPrice::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'company_id' => function (array $attributes): int {
                $product = Product::query()->find($attributes['product_id'])
                    ?? Product::factory()->create();

                return (int) $product->company_id;
            },
            'reference_cost' => '10.0000',
            'base_sale_price' => '15.000',
            'status' => ProductPriceStatus::Current,
        ];
    }

    public function forProduct(Product $product): static
    {
        return $this->state(fn (): array => [
            'product_id' => $product->id,
            'company_id' => $product->company_id,
        ]);
    }

    public function current(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductPriceStatus::Current,
        ]);
    }

    public function superseded(): static
    {
        return $this->state(fn (): array => [
            'status' => ProductPriceStatus::Superseded,
        ]);
    }
}
