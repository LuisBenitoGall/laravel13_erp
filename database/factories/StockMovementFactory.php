<?php

namespace Database\Factories;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StockMovement> */
class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'acronym' => strtoupper(fake()->unique()->lexify('??')),
            'name' => fake()->unique()->words(2, true),
            'sign' => StockMovementSign::Sum,
            'status' => StockMovementStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => StockMovementStatus::Inactive]);
    }

    public function subtract(): static
    {
        return $this->state(['sign' => StockMovementSign::Subtract]);
    }

    public function transfer(): static
    {
        return $this->state(['sign' => StockMovementSign::Transfer]);
    }

    public function internalReturn(): static
    {
        return $this->state(['sign' => StockMovementSign::InternalReturn]);
    }
}
