<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Enums\StockOperation;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Support\StockEntryRules;
use App\Domains\Inventory\Support\StockLineAppender;
use App\Domains\Inventory\Support\StockLotAllocator;
use App\Domains\Inventory\Support\StockLotRules;
use App\Domains\Inventory\Support\StockTotalSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecordStock
{
    public function __construct(
        private readonly StockEntryRules $rules,
        private readonly StockTotalSync $totals,
        private readonly StockLotAllocator $lots,
        private readonly StockLotRules $lotRules,
        private readonly StockLineAppender $lines,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Stock
    {
        return DB::transaction(function () use ($data): Stock {
            $companyId = $this->rules->companyId();
            $qty = $this->rules->normalizedQty($data['qty'] ?? null);
            $product = $this->rules->product($data['product_id'] ?? null, $companyId);
            $store = $this->rules->store($data['store_id'] ?? null, $companyId, lock: true);
            $movement = $this->rules->movement($data['stock_movement_id'] ?? null);

            if ($movement->sign === StockMovementSign::Transfer) {
                throw ValidationException::withMessages([
                    'stock_movement_id' => __('kardex_traspaso_no_disponible'),
                ]);
            }

            Product::query()->whereKey($product->id)->lockForUpdate()->first();

            $binId = $this->rules->resolveBinId($store, $data['store_bin_id'] ?? null);
            $unit = $this->rules->resolveUnit($product);
            $groupId = (string) Str::uuid();

            $operation = $movement->sign->increasesBalance()
                ? StockOperation::Sum
                : StockOperation::Subtract;

            if ($operation === StockOperation::Sum) {
                $lot = $this->lotRules->inboundLot($product, $companyId, $data);
                $line = $this->lines->append(
                    $product->id,
                    $store->id,
                    $binId,
                    $movement->id,
                    $unit->id,
                    $lot->id,
                    $qty,
                    $operation,
                    $groupId,
                );
            } else {
                $chosenLotId = $this->lotRules->outboundLotId($product, $data);
                $slices = $this->lots->allocateOutbound(
                    $companyId,
                    $product->id,
                    $store->id,
                    $binId,
                    $qty,
                    $chosenLotId,
                );
                $line = null;

                foreach ($slices as $slice) {
                    $line = $this->lines->append(
                        $product->id,
                        $store->id,
                        $binId,
                        $movement->id,
                        $unit->id,
                        $slice['lot_id'],
                        $slice['qty'],
                        $operation,
                        $groupId,
                    );
                }

                if ($line === null) {
                    throw ValidationException::withMessages([
                        'qty' => __('kardex_cantidad_debe_ser_positiva'),
                    ]);
                }
            }

            $this->totals->sync($product->id, $store->id);

            return $line;
        });
    }
}
