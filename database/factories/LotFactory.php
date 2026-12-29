<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Models\Lot;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lot> */
class LotFactory extends Factory
{
    protected $model = Lot::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'product_id' => Product::factory(),
            'code' => 'L-'.fake()->unique()->numerify('####'),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Lot $lot): void {
            $this->syncTenant($lot);
        });
    }

    private function syncTenant(Lot $lot): void
    {
        if ($lot->product_id === null) {
            return;
        }

        $product = Product::withoutGlobalScopes()->find($lot->product_id);

        if ($product !== null) {
            $lot->company_id ??= $product->company_id;
        }
    }
}
