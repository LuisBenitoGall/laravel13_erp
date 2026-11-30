<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Sincroniza Units adoptadas por un Product: set + ≤1 preferida.
 */
class SyncProductUnits
{
    /**
     * @param  list<int|string>  $unitIds
     */
    public function handle(Product $product, array $unitIds, ?int $defaultUnitId): Product
    {
        return DB::transaction(function () use ($product, $unitIds, $defaultUnitId): Product {
            $ids = array_values(array_unique(array_map('intval', $unitIds)));

            if ($ids === []) {
                $product->units()->detach();
                $product->touch();

                return $product->refresh();
            }

            $sync = [];
            foreach ($ids as $id) {
                $sync[$id] = [
                    'is_default' => $defaultUnitId !== null && $id === $defaultUnitId,
                ];
            }

            $product->units()->sync($sync);
            $product->touch();

            return $product->refresh();
        });
    }
}
