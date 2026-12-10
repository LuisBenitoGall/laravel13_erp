<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ProfitMargin> */
class ProfitMarginFactory extends Factory
{
    protected $model = ProfitMargin::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'company_id' => Company::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'description' => null,
            'margin_rate' => fake()->randomFloat(4, 0, 50),
            'status' => ProfitMarginStatus::Active,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => ProfitMarginStatus::Active,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => ProfitMarginStatus::Inactive,
        ]);
    }
}
