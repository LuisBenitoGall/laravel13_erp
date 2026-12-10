<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Tariff> */
class TariffFactory extends Factory
{
    protected $model = Tariff::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'company_id' => Company::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'description' => null,
            'discount_rate' => fake()->randomFloat(4, 0, 50),
            'status' => TariffStatus::Active,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => TariffStatus::Active,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => TariffStatus::Inactive,
        ]);
    }
}
