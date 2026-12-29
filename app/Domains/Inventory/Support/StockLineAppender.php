<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Enums\StockOperation;
use App\Domains\Inventory\Models\Stock;

/**
 * Añade una línea de kardex con result por producto+almacén+lote.
 */
class StockLineAppender
{
    public function __construct(
        private readonly StockLotAllocator $lots,
    ) {}

    public function append(
        int $productId,
        int $storeId,
        ?int $binId,
        int $movementId,
        int $unitId,
        int $lotId,
        string $qty,
        StockOperation $operation,
        ?string $operationGroupId,
    ): Stock {
        $previous = $this->lots->lotResult($productId, $storeId, $lotId);
        $result = $operation === StockOperation::Sum
            ? bcadd($previous, $qty, 3)
            : bcsub($previous, $qty, 3);

        return Stock::query()->create([
            'product_id' => $productId,
            'store_id' => $storeId,
            'store_bin_id' => $binId,
            'lot_id' => $lotId,
            'operation_group_id' => $operationGroupId,
            'stock_movement_id' => $movementId,
            'unit_id' => $unitId,
            'qty' => $qty,
            'result' => $result,
            'operation' => $operation,
        ]);
    }
}
