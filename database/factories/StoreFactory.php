<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Enums\StoreType;
use App\Domains\Inventory\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Store> */
class StoreFactory extends Factory
{
    protected $model = Store::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'company_id' => Company::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'type' => StoreType::Regular,
            'featured' => false,
            'status' => StoreStatus::Active,
            'address' => null,
            'cp' => null,
            'town_id' => null,
            'length_m' => null,
            'width_m' => null,
            'height_m' => null,
            'usable_volume' => null,
            'usable_volume_manual' => false,
            'has_map' => false,
        ];
    }

    public function hasMap(): static
    {
        return $this->state(fn (): array => [
            'has_map' => true,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => StoreStatus::Active,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => StoreStatus::Inactive,
            'featured' => false,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => [
            'featured' => true,
            'status' => StoreStatus::Active,
        ]);
    }

    public function ofType(StoreType $type): static
    {
        return $this->state(fn (): array => [
            'type' => $type,
        ]);
    }
}
