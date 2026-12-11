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
        ];
    }

    /**
     * Modo discount sin rates libres: el % efectivo sale del pool de tarifas.
     * Los tests deben crear `CustomerProviderTariff` + `Tariff` aparte.
     */
    public function discount(): static
    {
        return $this->state(fn (): array => [
            'pricing_mode' => CustomerPricingMode::Discount,
        ]);
    }

    /**
     * Modo margin sin rate libre: el % efectivo sale del pool de márgenes.
     * Los tests deben crear `CustomerProviderProfitMargin` + `ProfitMargin` aparte.
     */
    public function margin(): static
    {
        return $this->state(fn (): array => [
            'pricing_mode' => CustomerPricingMode::Margin,
        ]);
    }
}
