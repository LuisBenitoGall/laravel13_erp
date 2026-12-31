<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Actions\CreateLot;
use App\Domains\Inventory\Enums\StockOperation;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use Illuminate\Support\Collection;

/**
 * Asignación de lote: último creado / arranque `1` / FIFO sobre lotes vivos.
 */
class StockLotAllocator
{
    public function __construct(
        private readonly CreateLot $createLot,
    ) {}

    public function lastCreatedOrStartup(int $companyId, int $productId): Lot
    {
        $lot = Lot::query()
            ->where('product_id', $productId)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if ($lot !== null) {
            return $lot;
        }

        return $this->createLot->handle([
            'company_id' => $companyId,
            'product_id' => $productId,
            'code' => Lot::STARTUP_CODE,
        ], systemBootstrap: true);
    }

    public function findLiveLot(int $productId, int $lotId): ?Lot
    {
        return Lot::query()
            ->whereKey($lotId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Reparte una salida FIFO. Cada ítem: lot_id + qty a restar.
     *
     * @return list<array{lot_id: int, qty: string}>
     */
    public function allocateOutbound(
        int $companyId,
        int $productId,
        int $storeId,
        ?int $binId,
        string $qty,
        ?int $lotId = null,
    ): array {
        if ($lotId !== null) {
            return [['lot_id' => $lotId, 'qty' => $qty]];
        }

        $orderedLotIds = $this->fifoLotIds($productId, $storeId, $binId);
        $remaining = $qty;
        $slices = [];
        $lastTouched = null;

        foreach ($orderedLotIds as $fifoLotId) {
            if ($binId !== null) {
                $current = $this->lotBinBalance($productId, $storeId, $binId, $fifoLotId);
            } else {
                $current = $this->lotResult($productId, $storeId, $fifoLotId);
            }

            if (bccomp($current, '0', 3) <= 0) {
                continue;
            }

            $take = bccomp($current, $remaining, 3) < 0 ? $current : $remaining;
            $slices[] = ['lot_id' => $fifoLotId, 'qty' => $take];
            $remaining = bcsub($remaining, $take, 3);
            $lastTouched = $fifoLotId;

            if (bccomp($remaining, '0', 3) === 0) {
                break;
            }
        }

        if (bccomp($remaining, '0', 3) > 0) {
            $fallback = $lastTouched ?? $this->lastCreatedOrStartup($companyId, $productId)->id;

            $slices[] = ['lot_id' => $fallback, 'qty' => $remaining];
        }

        return $this->mergeSlices($slices);
    }

    public function lotResult(int $productId, int $storeId, int $lotId): string
    {
        $last = Stock::query()
            ->where('product_id', $productId)
            ->where('store_id', $storeId)
            ->where('lot_id', $lotId)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        return $last !== null ? StockBalance::format($last->result) : '0.000';
    }

    /**
     * Saldo de lote en una celda: suma con signo de qty (D6; sin result por celda).
     */
    private function lotBinBalance(int $productId, int $storeId, int $binId, int $lotId): string
    {
        $value = Stock::query()
            ->where('stocks.product_id', $productId)
            ->where('stocks.store_id', $storeId)
            ->where('stocks.store_bin_id', $binId)
            ->where('stocks.lot_id', $lotId)
            ->selectRaw(StockBalance::signedQtySql().' as quantity')
            ->value('quantity');

        return StockBalance::format($value);
    }

    /**
     * @return list<int>
     */
    private function fifoLotIds(int $productId, int $storeId, ?int $binId): array
    {
        $query = Stock::query()
            ->join('lots', 'lots.id', '=', 'stocks.lot_id')
            ->where('stocks.product_id', $productId)
            ->where('stocks.store_id', $storeId)
            ->where('stocks.operation', StockOperation::Sum)
            ->whereNull('lots.deleted_at')
            ->when($binId !== null, fn ($inner) => $inner->where('stocks.store_bin_id', $binId))
            ->groupBy('stocks.lot_id')
            ->select('stocks.lot_id')
            ->selectRaw('MIN(stocks.id) as first_in')
            ->orderBy('first_in');

        /** @var Collection<int, Stock> $rows */
        $rows = $query->get();

        return $rows
            ->map(fn (Stock $row): int => (int) $row->lot_id)
            ->values()
            ->all();
    }

    /**
     * @param  list<array{lot_id: int, qty: string}>  $slices
     * @return list<array{lot_id: int, qty: string}>
     */
    private function mergeSlices(array $slices): array
    {
        $merged = [];

        foreach ($slices as $slice) {
            $lotId = $slice['lot_id'];

            if (! isset($merged[$lotId])) {
                $merged[$lotId] = $slice;

                continue;
            }

            $merged[$lotId]['qty'] = bcadd($merged[$lotId]['qty'], $slice['qty'], 3);
        }

        return array_values($merged);
    }
}
