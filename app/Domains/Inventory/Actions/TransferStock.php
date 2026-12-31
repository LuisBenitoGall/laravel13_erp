<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Enums\StockOperation;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Support\StockEntryRules;
use App\Domains\Inventory\Support\StockLineAppender;
use App\Domains\Inventory\Support\StockLotAllocator;
use App\Domains\Inventory\Support\StockLotRules;
use App\Domains\Inventory\Support\StockTotalSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransferStock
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
     * @return array{origin: Stock, destination: Stock}
     */
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $companyId = $this->rules->companyId();
            $qty = $this->rules->normalizedQty($data['qty'] ?? null);
            $product = $this->rules->product($data['product_id'] ?? null, $companyId);
            $movement = $this->rules->movement($data['stock_movement_id'] ?? null);

            if ($movement->sign !== StockMovementSign::Transfer) {
                throw ValidationException::withMessages([
                    'stock_movement_id' => __('kardex_traspaso_tipo_invalido'),
                ]);
            }

            $originId = (int) ($data['origin_store_id'] ?? 0);
            $destinationId = (int) ($data['destination_store_id'] ?? 0);

            if ($originId === 0 || $destinationId === 0 || $originId === $destinationId) {
                throw ValidationException::withMessages([
                    'destination_store_id' => __('kardex_traspaso_mismo_almacen'),
                ]);
            }

            [$firstId, $secondId] = $originId < $destinationId
                ? [$originId, $destinationId]
                : [$destinationId, $originId];

            $locked = [];
            $locked[$firstId] = $this->rules->store(
                $firstId,
                $companyId,
                $firstId === $originId ? 'origin_store_id' : 'destination_store_id',
                lock: true,
            );
            $locked[$secondId] = $this->rules->store(
                $secondId,
                $companyId,
                $secondId === $originId ? 'origin_store_id' : 'destination_store_id',
                lock: true,
            );

            /** @var Store $origin */
            $origin = $locked[$originId];
            /** @var Store $destination */
            $destination = $locked[$destinationId];

            Product::query()->whereKey($product->id)->lockForUpdate()->first();

            $originBinId = $this->rules->resolveBinId(
                $origin,
                $data['origin_store_bin_id'] ?? null,
                'origin_store_bin_id',
            );
            $destinationBinId = $this->rules->resolveBinId(
                $destination,
                $data['destination_store_bin_id'] ?? null,
                'destination_store_bin_id',
            );
            $unit = $this->rules->resolveUnit($product);
            $groupId = (string) Str::uuid();

            $chosenLotId = $this->lotRules->outboundLotId($product, $data);
            $slices = $this->lots->allocateOutbound(
                $companyId,
                $product->id,
                $origin->id,
                $originBinId,
                $qty,
                $chosenLotId,
            );

            if ($slices === []) {
                throw ValidationException::withMessages([
                    'qty' => __('kardex_cantidad_debe_ser_positiva'),
                ]);
            }

            $first = $slices[0];
            $originLine = $this->lines->append(
                $product->id,
                $origin->id,
                $originBinId,
                $movement->id,
                $unit->id,
                $first['lot_id'],
                $first['qty'],
                StockOperation::Subtract,
                $groupId,
            );
            $destinationLine = $this->lines->append(
                $product->id,
                $destination->id,
                $destinationBinId,
                $movement->id,
                $unit->id,
                $first['lot_id'],
                $first['qty'],
                StockOperation::Sum,
                $groupId,
            );

            foreach (array_slice($slices, 1) as $slice) {
                $originLine = $this->lines->append(
                    $product->id,
                    $origin->id,
                    $originBinId,
                    $movement->id,
                    $unit->id,
                    $slice['lot_id'],
                    $slice['qty'],
                    StockOperation::Subtract,
                    $groupId,
                );
                $destinationLine = $this->lines->append(
                    $product->id,
                    $destination->id,
                    $destinationBinId,
                    $movement->id,
                    $unit->id,
                    $slice['lot_id'],
                    $slice['qty'],
                    StockOperation::Sum,
                    $groupId,
                );
            }

            $this->totals->sync($product->id, $origin->id);
            $this->totals->sync($product->id, $destination->id);

            return [
                'origin' => $originLine,
                'destination' => $destinationLine,
            ];
        });
    }
}
