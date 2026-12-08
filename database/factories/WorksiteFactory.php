<?php

namespace Database\Factories;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Worksite;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Worksite> */
class WorksiteFactory extends Factory
{
    protected $model = Worksite::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = 'Obra '.fake()->unique()->city();

        return [
            'company_id' => Company::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'billing_center' => false,
            'status' => WorksiteStatus::Active,
        ];
    }

    public function billingCenter(): static
    {
        return $this->state(fn (): array => [
            'billing_center' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => WorksiteStatus::Inactive,
        ]);
    }
}
