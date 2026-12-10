<?php

namespace Database\Factories;

use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderTariff;
use App\Domains\Catalog\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerProviderTariff> */
class CustomerProviderTariffFactory extends Factory
{
    protected $model = CustomerProviderTariff::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'customer_provider_id' => CustomerProvider::factory(),
            'tariff_id' => Tariff::factory(),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (): array => [
            'is_default' => true,
        ]);
    }
}
