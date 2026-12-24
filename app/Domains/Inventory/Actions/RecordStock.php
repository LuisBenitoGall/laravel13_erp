<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordStock
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Stock
    {
        return DB::transaction(function () use ($data): Stock {
            $companyId = app(CurrentCompany::class)->id();

            if ($companyId === null) {
                throw ValidationException::withMessages([
                    'company_id' => __('kardex_company_requerida'),
                ]);
            }

            $qty = $this->normalizedQty($data['qty'] ?? null);

            $product = Product::query()->find($data['product_id'] ?? null);
            $store = Store::query()->whereKey($data['store_id'] ?? null)->lockForUpdate()->first();
            $movement = StockMovement::query()->find($data['stock_movement_id'] ?? null);

            if ($product === null || (int) $product->company_id !== $companyId) {
                throw ValidationException::withMessages([
                    'product_id' => __('kardex_producto_no_encontrado'),
                ]);
            }

            if ($store === null || (int) $store->company_id !== $companyId) {
                throw ValidationException::withMessages([
                    'store_id' => __('kardex_almacen_no_encontrado'),
                ]);
            }

            if ($movement === null) {
                throw ValidationException::withMessages([
                    'stock_movement_id' => __('kardex_tipo_no_encontrado'),
                ]);
            }

            if (! $product->stock_management) {
                throw ValidationException::withMessages([
                    'product_id' => __('kardex_producto_sin_stock'),
                ]);
            }

            if ($store->status !== StoreStatus::Active) {
                throw ValidationException::withMessages([
                    'store_id' => __('kardex_almacen_inactivo'),
                ]);
            }

            if ($movement->status !== StockMovementStatus::Active) {
                throw ValidationException::withMessages([
                    'stock_movement_id' => __('kardex_tipo_inactivo'),
                ]);
            }

            if ($movement->sign === StockMovementSign::Transfer) {
                throw ValidationException::withMessages([
                    'stock_movement_id' => __('kardex_traspaso_no_disponible'),
                ]);
            }

            $binId = $this->resolveBinId($store, $data['store_bin_id'] ?? null);
            $unit = $this->resolveUnit($product);

            $last = Stock::query()
                ->where('product_id', $product->id)
                ->where('store_id', $store->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $previous = $last !== null ? (string) $last->result : '0.000';
            $result = $this->applySign($previous, $qty, $movement->sign);

            return Stock::query()->create([
                'product_id' => $product->id,
                'store_id' => $store->id,
                'store_bin_id' => $binId,
                'stock_movement_id' => $movement->id,
                'unit_id' => $unit->id,
                'qty' => $qty,
                'result' => $result,
            ]);
        });
    }

    private function normalizedQty(mixed $qty): string
    {
        if (! is_numeric($qty) || bccomp((string) $qty, '0', 3) <= 0) {
            throw ValidationException::withMessages([
                'qty' => __('kardex_cantidad_debe_ser_positiva'),
            ]);
        }

        return bcadd((string) $qty, '0', 3);
    }

    private function resolveBinId(Store $store, mixed $binId): ?int
    {
        if (! $store->has_map) {
            if ($binId !== null && $binId !== '') {
                throw ValidationException::withMessages([
                    'store_bin_id' => __('kardex_hueco_no_permitido'),
                ]);
            }

            return null;
        }

        if ($binId === null || $binId === '') {
            throw ValidationException::withMessages([
                'store_bin_id' => __('kardex_hueco_requerido'),
            ]);
        }

        $bin = StoreBin::query()->find($binId);

        if ($bin === null || (int) $bin->store_id !== (int) $store->id) {
            throw ValidationException::withMessages([
                'store_bin_id' => __('kardex_hueco_no_de_este_almacen'),
            ]);
        }

        if ($bin->status !== StoreBinStatus::Active) {
            throw ValidationException::withMessages([
                'store_bin_id' => __('kardex_hueco_inactivo'),
            ]);
        }

        return $bin->id;
    }

    private function resolveUnit(Product $product): Unit
    {
        if ($product->units()->exists()) {
            $base = $product->baseUnit();

            if ($base === null) {
                throw ValidationException::withMessages([
                    'unit_id' => __('kardex_unidad_base_ausente'),
                ]);
            }

            return $base;
        }

        $defaults = Unit::query()
            ->where('is_default', true)
            ->where('status', UnitStatus::Active)
            ->get();

        if ($defaults->count() === 0) {
            throw ValidationException::withMessages([
                'unit_id' => __('kardex_unidad_default_ausente'),
            ]);
        }

        if ($defaults->count() > 1) {
            throw ValidationException::withMessages([
                'unit_id' => __('kardex_unidad_default_ambigua'),
            ]);
        }

        /** @var Unit $default */
        $default = $defaults->sole();

        return $default;
    }

    private function applySign(string $previous, string $qty, StockMovementSign $sign): string
    {
        if ($sign->increasesBalance()) {
            return bcadd($previous, $qty, 3);
        }

        if ($sign->decreasesBalance()) {
            return bcsub($previous, $qty, 3);
        }

        throw ValidationException::withMessages([
            'stock_movement_id' => __('kardex_traspaso_no_disponible'),
        ]);
    }
}
