<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorksiteProviderProfitMargin> */
class WorksiteProviderProfitMarginFactory extends Factory
{
    protected $model = WorksiteProviderProfitMargin::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'worksite_id' => Worksite::factory(),
            'provider_id' => Company::factory(),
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
