<?php

namespace Database\Factories;

use App\Domains\Admin\Models\CustomerProductPrice;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerProductPrice> */
class CustomerProductPriceFactory extends Factory
{
    protected $model = CustomerProductPrice::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'customer_provider_id' => CustomerProvider::factory(),
            'product_id' => function (array $attributes): int {
                $cp = CustomerProvider::query()
                    ->withoutGlobalScopes()
                    ->findOrFail($attributes['customer_provider_id']);

                return (int) Product::factory()->create([
                    'company_id' => $cp->provider_id,
                ])->id;
            },
            'worksite_id' => null,
            'price' => '100.000',
        ];
    }

    public function forCustomerProvider(CustomerProvider $customerProvider): static
    {
        return $this->state(fn (): array => [
            'customer_provider_id' => $customerProvider->id,
        ]);
    }

    public function forProduct(Product $product): static
    {
        return $this->state(fn (): array => [
            'product_id' => $product->id,
        ]);
    }

    public function forWorksite(Worksite $worksite): static
    {
        return $this->state(fn (): array => [
            'customer_provider_id' => $worksite->customer_provider_id,
            'worksite_id' => $worksite->id,
        ]);
    }
}
