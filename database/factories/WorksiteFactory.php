<?php

namespace Database\Factories;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Worksite> */
class WorksiteFactory extends Factory
{
    protected $model = Worksite::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'customer_provider_id' => CustomerProvider::factory(),
            'provider_id' => function (array $attributes): int {
                return (int) CustomerProvider::query()
                    ->whereKey($attributes['customer_provider_id'])
                    ->value('provider_id');
            },
            'name' => fake()->words(3, true),
            'status' => WorksiteStatus::Active,
            'discount_rates' => null,
            'margin_rate' => null,
        ];
    }

    /**
     * @param  list<float|int|string>  $rates
     */
    public function withDiscountOverride(array $rates = [15, 5]): static
    {
        return $this->state(fn (): array => [
            'discount_rates' => $rates,
            'margin_rate' => null,
        ]);
    }

    public function withMarginOverride(string $rate = '18.0000'): static
    {
        return $this->state(fn (): array => [
            'discount_rates' => null,
            'margin_rate' => $rate,
        ]);
    }
}
