<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\StockTotal;

/**
 * Upsert del consolidado producto × almacén (D6): suma de result vigentes de lotes.
 */
class StockTotalSync
{
    public function sync(int $productId, int $storeId, ?string $total = null): StockTotal
    {
        $row = StockTotal::query()->firstOrNew([
            'product_id' => $productId,
            'store_id' => $storeId,
        ]);

        $row->total = $total ?? $this->sumLotResults($productId, $storeId);
        $row->save();

        return $row;
    }

    public function sumLotResults(int $productId, int $storeId): string
    {
        $latestIds = Stock::query()
            ->selectRaw('MAX(id) as id')
            ->where('product_id', $productId)
            ->where('store_id', $storeId)
            ->groupBy('lot_id')
            ->pluck('id');

        if ($latestIds->isEmpty()) {
            return '0.000';
        }

        $sum = Stock::query()
            ->whereIn('id', $latestIds)
            ->selectRaw('COALESCE(SUM(result), 0) as quantity')
            ->value('quantity');

        return StockBalance::format($sum);
    }
}
