<?php

namespace Database\Factories;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorksiteLocation> */
class WorksiteLocationFactory extends Factory
{
    protected $model = WorksiteLocation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'worksite_id' => Worksite::factory(),
            'company_id' => fn (array $attributes): int => (int) Worksite::query()
                ->withoutGlobalScope('company')
                ->whereKey($attributes['worksite_id'])
                ->value('company_id'),
            'address' => fake()->streetAddress(),
            'cp' => fake()->numerify('#####'),
            'town_id' => null,
            'featured' => false,
            'status' => WorksiteLocationStatus::Active,
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (): array => [
            'featured' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => WorksiteLocationStatus::Inactive,
        ]);
    }
}
