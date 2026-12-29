<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Models\StockTotal;
use App\Domains\Inventory\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StockTotal> */
class StockTotalFactory extends Factory
{
    protected $model = StockTotal::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'product_id' => Product::factory(),
            'store_id' => Store::factory(),
            'total' => '0.000',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (StockTotal $total): void {
            $this->syncTenant($total);
        });
    }

    private function syncTenant(StockTotal $total): void
    {
        if ($total->store_id === null) {
            return;
        }

        $store = Store::withoutGlobalScopes()->find($total->store_id);
        if ($store === null) {
            return;
        }

        $total->company_id = $store->company_id;

        if ($total->product_id === null) {
            return;
        }

        $product = Product::withoutGlobalScopes()->find($total->product_id);
        if ($product !== null && (int) $product->company_id !== (int) $store->company_id) {
            $product->forceFill(['company_id' => $store->company_id])->saveQuietly();
        }
    }
}
