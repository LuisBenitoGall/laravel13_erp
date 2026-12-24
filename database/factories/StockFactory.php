<?php

namespace Database\Factories;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Stock> */
class StockFactory extends Factory
{
    protected $model = Stock::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'product_id' => Product::factory(),
            'store_id' => Store::factory(),
            'store_bin_id' => null,
            'stock_movement_id' => StockMovement::factory(),
            'unit_id' => Unit::factory(),
            'qty' => '1.000',
            'result' => '1.000',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Stock $stock): void {
            $this->syncTenant($stock);
        });
    }

    private function syncTenant(Stock $stock): void
    {
        if ($stock->company_id === null && $stock->store_id !== null) {
            $store = Store::withoutGlobalScopes()->find($stock->store_id);
            if ($store !== null) {
                $stock->company_id = $store->company_id;
            }
        }

        if ($stock->product_id !== null) {
            $product = Product::withoutGlobalScopes()->find($stock->product_id);
            if ($product !== null) {
                $stock->company_id ??= $product->company_id;
            }
        }
    }
}
