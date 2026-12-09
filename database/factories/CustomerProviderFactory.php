<?php

namespace Database\Factories;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerProvider> */
class CustomerProviderFactory extends Factory
{
    protected $model = CustomerProvider::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'provider_id' => Company::factory(),
            'customer_id' => Company::factory(),
            'b2b' => true,
            'b2c' => false,
            'pricing_mode' => CustomerPricingMode::None,
            'discount_rates' => [],
            'margin_rate' => null,
        ];
    }

    /**
     * @param  list<float|int|string>  $rates
     */
    public function discount(array $rates = [10, 5]): static
    {
        return $this->state(fn (): array => [
            'pricing_mode' => CustomerPricingMode::Discount,
            'discount_rates' => $rates,
            'margin_rate' => null,
        ]);
    }

    public function margin(string $rate = '25.0000'): static
    {
        return $this->state(fn (): array => [
            'pricing_mode' => CustomerPricingMode::Margin,
            'discount_rates' => [],
            'margin_rate' => $rate,
        ]);
    }
}
