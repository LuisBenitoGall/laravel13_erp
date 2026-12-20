<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProfitMarginProductExclusion> */
class ProfitMarginProductExclusionFactory extends Factory
{
    protected $model = ProfitMarginProductExclusion::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'profit_margin_id' => function (array $attributes): int {
                return ProfitMargin::factory()->create([
                    'company_id' => $attributes['company_id'],
                ])->id;
            },
            'product_id' => function (array $attributes): int {
                return Product::factory()->active()->create([
                    'company_id' => $attributes['company_id'],
                ])->id;
            },
            'margin_rate' => '5.0000',
        ];
    }
}
