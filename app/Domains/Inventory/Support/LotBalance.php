<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;

/**
 * Saldo de lote por almacén y ubicaciones (D4 / D8).
 */
class LotBalance
{
    public function storeBalance(Lot $lot, int $storeId, bool $lock = false): string
    {
        $query = Stock::query()
            ->where('product_id', $lot->product_id)
            ->where('store_id', $storeId)
            ->where('lot_id', $lot->id)
            ->orderByDesc('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $last = $query->first();

        return $last !== null ? StockBalance::format($last->result) : '0.000';
    }

    public function companyBalance(Lot $lot): string
    {
        $total = '0.000';

        foreach ($this->storeIdsWithLines($lot) as $storeId) {
            $total = bcadd($total, $this->storeBalance($lot, $storeId), 3);
        }

        return StockBalance::format($total);
    }

    /**
     * Vacío solo si el saldo es 0 en todos los almacenes (D8).
     */
    public function isEmpty(Lot $lot, bool $lock = false): bool
    {
        foreach ($this->storeIdsWithLines($lot) as $storeId) {
            if (! StockBalance::isZero($this->storeBalance($lot, $storeId, $lock))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Almacenes no soft-deleted (incluye Inactive) con saldo de lote ≠ 0.
     *
     * @return list<array{store_id: int, store_name: string, balance: string}>
     */
    public function locations(Lot $lot): array
    {
        $storeIds = $this->storeIdsWithLines($lot);

        if ($storeIds === []) {
            return [];
        }

        $stores = Store::query()
            ->whereIn('id', $storeIds)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']);

        $locations = [];

        foreach ($stores as $store) {
            $balance = $this->storeBalance($lot, (int) $store->id);

            if (StockBalance::isZero($balance)) {
                continue;
            }

            $locations[] = [
                'store_id' => (int) $store->id,
                'store_name' => (string) $store->name,
                'balance' => $balance,
            ];
        }

        return $locations;
    }

    /**
     * @return list<int>
     */
    private function storeIdsWithLines(Lot $lot): array
    {
        return Stock::query()
            ->where('lot_id', $lot->id)
            ->distinct()
            ->orderBy('store_id')
            ->pluck('store_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }
}
