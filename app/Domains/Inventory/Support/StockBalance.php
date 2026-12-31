<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Enums\StockOperation;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * Lecturas de existencias: almacén = suma de result vigentes de lotes; celda = suma con signo.
 */
final class StockBalance
{
    public static function format(mixed $value): string
    {
        return bcadd((string) ($value ?? '0'), '0', 3);
    }

    public static function isZero(mixed $value): bool
    {
        return bccomp(self::format($value), '0', 3) === 0;
    }

    public static function signedQtySql(): string
    {
        return "COALESCE(SUM(CASE WHEN stocks.operation = 's' THEN stocks.qty WHEN stocks.operation = 'r' THEN -stocks.qty ELSE 0 END), 0)";
    }

    public function latestStoreLine(int $productId, int $storeId): ?Stock
    {
        return Stock::query()
            ->where('product_id', $productId)
            ->where('store_id', $storeId)
            ->orderByDesc('id')
            ->first();
    }

    public function storeBalance(int $productId, int $storeId): ?string
    {
        $line = $this->latestStoreLine($productId, $storeId);

        if ($line === null) {
            return null;
        }

        return app(StockTotalSync::class)->sumLotResults($productId, $storeId);
    }

    /**
     * Saldos D6 de un producto en varios almacenes (suma de result vigentes por lote).
     *
     * @param  list<int>  $storeIds
     * @return array<int, string>
     */
    public function storeBalancesForProduct(int $productId, array $storeIds): array
    {
        $balances = [];

        foreach ($storeIds as $storeId) {
            $balances[$storeId] = '0.000';
        }

        if ($storeIds === []) {
            return $balances;
        }

        $latestIds = Stock::query()
            ->selectRaw('MAX(id) as id')
            ->where('product_id', $productId)
            ->whereIn('store_id', $storeIds)
            ->groupBy('store_id', 'lot_id')
            ->pluck('id');

        if ($latestIds->isEmpty()) {
            return $balances;
        }

        $rows = Stock::query()
            ->whereIn('id', $latestIds)
            ->groupBy('store_id')
            ->select('store_id')
            ->selectRaw('COALESCE(SUM(result), 0) as quantity')
            ->get();

        foreach ($rows as $row) {
            $balances[(int) $row->store_id] = self::format($row->getAttribute('quantity'));
        }

        return $balances;
    }

    public function binProductBalance(int $productId, int $storeId, int $binId): string
    {
        $value = Stock::query()
            ->where('stocks.product_id', $productId)
            ->where('stocks.store_id', $storeId)
            ->where('stocks.store_bin_id', $binId)
            ->selectRaw(self::signedQtySql().' as quantity')
            ->value('quantity');

        return self::format($value);
    }

    public function binTotal(StoreBin $bin): string
    {
        $value = Stock::query()
            ->where('stocks.store_bin_id', $bin->id)
            ->selectRaw(self::signedQtySql().' as quantity')
            ->value('quantity');

        return self::format($value);
    }

    /**
     * Agregado set-based de cantidad por celda (todas las líneas de esa celda).
     *
     * @return Builder<Stock>
     */
    public function binTotalsQuery(): Builder
    {
        return Stock::query()
            ->whereNotNull('stocks.store_bin_id')
            ->groupBy('stocks.store_bin_id')
            ->select('stocks.store_bin_id')
            ->selectRaw(self::signedQtySql().' as quantity');
    }

    /**
     * Última línea por producto+almacén, incluido saldo 0 si hubo movimientos.
     *
     * @return Builder<Stock>
     */
    public function indexQuery(): Builder
    {
        $latestIds = Stock::query()
            ->selectRaw('MAX(id) as id')
            ->groupBy('product_id', 'store_id');

        return Stock::query()
            ->select('stocks.*')
            ->selectRaw('products.name as product_name')
            ->selectRaw('stores.name as store_name')
            ->selectRaw('COALESCE(stock_totals.total, 0) as quantity')
            ->join('products', function (JoinClause $join): void {
                $join->on('products.id', '=', 'stocks.product_id')
                    ->whereNull('products.deleted_at');
            })
            ->join('stores', function (JoinClause $join): void {
                $join->on('stores.id', '=', 'stocks.store_id')
                    ->whereNull('stores.deleted_at');
            })
            ->leftJoin('stock_totals', function (JoinClause $join): void {
                $join->on('stock_totals.product_id', '=', 'stocks.product_id')
                    ->on('stock_totals.store_id', '=', 'stocks.store_id')
                    ->on('stock_totals.company_id', '=', 'stocks.company_id');
            })
            ->with(['product', 'store', 'unit'])
            ->whereIn('stocks.id', $latestIds);
    }

    /**
     * Histórico de un producto en todos los almacenes (D1/D4).
     *
     * @return Builder<Stock>
     */
    public function historyQuery(Product $product, ?int $lotId = null): Builder
    {
        return Stock::query()
            ->select('stocks.*')
            ->selectRaw('stores.name as store_name')
            ->selectRaw('stock_movements.name as movement_name')
            ->selectRaw('store_bins.code as bin_code')
            ->selectRaw("CASE WHEN stocks.operation = 'r' THEN -stocks.qty ELSE stocks.qty END as signed_qty")
            ->join('stores', 'stores.id', '=', 'stocks.store_id')
            ->join('stock_movements', 'stock_movements.id', '=', 'stocks.stock_movement_id')
            ->leftJoin('store_bins', 'store_bins.id', '=', 'stocks.store_bin_id')
            ->with(['store', 'movement', 'bin'])
            ->where('stocks.product_id', $product->id)
            ->when($lotId !== null, fn (Builder $query) => $query->where('stocks.lot_id', $lotId));
    }

    public static function signedQty(Stock $line): string
    {
        $qty = self::format($line->qty);

        if ($line->operation === StockOperation::Subtract) {
            return bcmul($qty, '-1', 3);
        }

        return $qty;
    }

    /**
     * Celdas de un producto en un almacén con saldo de celda ≠ 0.
     *
     * @return Builder<StoreBin>
     */
    public function productBinQuery(Product $product, Store $store): Builder
    {
        $qty = Stock::query()
            ->where('stocks.product_id', $product->id)
            ->where('stocks.store_id', $store->id)
            ->whereNotNull('stocks.store_bin_id')
            ->groupBy('stocks.store_bin_id')
            ->select('stocks.store_bin_id')
            ->selectRaw(self::signedQtySql().' as quantity');

        $inner = StoreBin::query()
            ->select('store_bins.*')
            ->selectRaw('COALESCE(bin_qty.quantity, 0) as quantity')
            ->leftJoinSub($qty, 'bin_qty', 'bin_qty.store_bin_id', '=', 'store_bins.id')
            ->where('store_bins.store_id', $store->id);

        return StoreBin::query()
            ->fromSub($inner, 'store_bins')
            ->where('quantity', '!=', 0);
    }

    /**
     * Listado de celdas de zona con cantidad agregada (vacía = 0).
     *
     * @param  Builder<StoreBin>  $bins
     * @return Builder<StoreBin>
     */
    public function zoneBinsWithQuantityQuery(Builder $bins): Builder
    {
        $inner = $bins
            ->select('store_bins.*')
            ->selectRaw('COALESCE(bin_qty.quantity, 0) as quantity')
            ->leftJoinSub($this->binTotalsQuery(), 'bin_qty', 'bin_qty.store_bin_id', '=', 'store_bins.id');

        return StoreBin::query()->fromSub($inner, 'store_bins');
    }

    /**
     * @return Builder<Stock>
     */
    public function storeExistenciasQuery(Store $store): Builder
    {
        if ($store->has_map) {
            return $this->storeMappedExistenciasQuery($store);
        }

        $latestIds = Stock::query()
            ->selectRaw('MAX(id) as id')
            ->where('store_id', $store->id)
            ->groupBy('product_id', 'store_id');

        return Stock::query()
            ->select('stocks.*')
            ->selectRaw('products.name as product_name')
            ->selectRaw('COALESCE(stock_totals.total, 0) as quantity')
            ->join('products', function (JoinClause $join): void {
                $join->on('products.id', '=', 'stocks.product_id')
                    ->whereNull('products.deleted_at');
            })
            ->join('stores', function (JoinClause $join): void {
                $join->on('stores.id', '=', 'stocks.store_id')
                    ->whereNull('stores.deleted_at');
            })
            ->leftJoin('stock_totals', function (JoinClause $join): void {
                $join->on('stock_totals.product_id', '=', 'stocks.product_id')
                    ->on('stock_totals.store_id', '=', 'stocks.store_id')
                    ->on('stock_totals.company_id', '=', 'stocks.company_id');
            })
            ->with(['product', 'unit'])
            ->where('stocks.store_id', $store->id)
            ->whereIn('stocks.id', $latestIds)
            ->whereRaw('COALESCE(stock_totals.total, 0) != 0');
    }

    /**
     * @return Builder<Stock>
     */
    private function storeMappedExistenciasQuery(Store $store): Builder
    {
        $signed = self::signedQtySql();

        $inner = Stock::query()
            ->join('products', function (JoinClause $join): void {
                $join->on('products.id', '=', 'stocks.product_id')
                    ->whereNull('products.deleted_at');
            })
            ->join('store_bins', function (JoinClause $join): void {
                $join->on('store_bins.id', '=', 'stocks.store_bin_id')
                    ->whereNull('store_bins.deleted_at');
            })
            ->join('stores', function (JoinClause $join): void {
                $join->on('stores.id', '=', 'stocks.store_id')
                    ->whereNull('stores.deleted_at');
            })
            ->where('stocks.store_id', $store->id)
            ->whereNotNull('stocks.store_bin_id')
            ->groupBy(
                'stocks.company_id',
                'stocks.product_id',
                'stocks.store_id',
                'stocks.store_bin_id',
                'products.name',
                'store_bins.code',
            )
            ->selectRaw('MIN(stocks.id) as id')
            ->selectRaw('stocks.company_id')
            ->selectRaw('stocks.product_id')
            ->selectRaw('stocks.store_id')
            ->selectRaw('stocks.store_bin_id')
            ->selectRaw('products.name as product_name')
            ->selectRaw('store_bins.code as bin_code')
            ->selectRaw($signed.' as quantity')
            ->havingRaw($signed.' != 0');

        return Stock::query()
            ->fromSub($inner, 'stocks')
            ->select('stocks.*');
    }
}
