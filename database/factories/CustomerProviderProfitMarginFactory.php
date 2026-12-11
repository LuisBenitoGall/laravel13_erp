<?php

namespace Database\Factories;

use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerProviderProfitMargin> */
class CustomerProviderProfitMarginFactory extends Factory
{
    protected $model = CustomerProviderProfitMargin::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'customer_provider_id' => CustomerProvider::factory(),
            'profit_margin_id' => ProfitMargin::factory(),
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
