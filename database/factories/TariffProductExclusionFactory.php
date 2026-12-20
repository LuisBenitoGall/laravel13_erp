<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TariffProductExclusion> */
class TariffProductExclusionFactory extends Factory
{
    protected $model = TariffProductExclusion::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'tariff_id' => function (array $attributes): int {
                return Tariff::factory()->create([
                    'company_id' => $attributes['company_id'],
                ])->id;
            },
            'product_id' => function (array $attributes): int {
                return Product::factory()->active()->create([
                    'company_id' => $attributes['company_id'],
                ])->id;
            },
            'discount_rate' => '5.0000',
        ];
    }
}
