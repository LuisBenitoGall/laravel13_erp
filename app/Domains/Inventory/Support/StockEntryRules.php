<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\ValidationException;

/**
 * Validaciones compartidas de alta y traspaso de stock.
 */
class StockEntryRules
{
    public function companyId(): int
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId === null) {
            throw ValidationException::withMessages([
                'company_id' => __('kardex_company_requerida'),
            ]);
        }

        return $companyId;
    }

    public function normalizedQty(mixed $qty): string
    {
        if (! is_numeric($qty) || bccomp((string) $qty, '0', 3) <= 0) {
            throw ValidationException::withMessages([
                'qty' => __('kardex_cantidad_debe_ser_positiva'),
            ]);
        }

        return bcadd((string) $qty, '0', 3);
    }

    public function product(mixed $productId, int $companyId): Product
    {
        $product = Product::query()->find($productId);

        if ($product === null || (int) $product->company_id !== $companyId) {
            throw ValidationException::withMessages([
                'product_id' => __('kardex_producto_no_encontrado'),
            ]);
        }

        if (! $product->stock_management) {
            throw ValidationException::withMessages([
                'product_id' => __('kardex_producto_sin_stock'),
            ]);
        }

        return $product;
    }

    public function store(mixed $storeId, int $companyId, string $field = 'store_id', bool $lock = false): Store
    {
        $query = Store::query()->whereKey($storeId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $store = $query->first();

        if ($store === null || (int) $store->company_id !== $companyId) {
            throw ValidationException::withMessages([
                $field => __('kardex_almacen_no_encontrado'),
            ]);
        }

        if ($store->status !== StoreStatus::Active) {
            throw ValidationException::withMessages([
                $field => __('kardex_almacen_inactivo'),
            ]);
        }

        return $store;
    }

    public function movement(mixed $movementId): StockMovement
    {
        $movement = StockMovement::query()->find($movementId);

        if ($movement === null) {
            throw ValidationException::withMessages([
                'stock_movement_id' => __('kardex_tipo_no_encontrado'),
            ]);
        }

        if ($movement->status !== StockMovementStatus::Active) {
            throw ValidationException::withMessages([
                'stock_movement_id' => __('kardex_tipo_inactivo'),
            ]);
        }

        return $movement;
    }

    public function resolveBinId(Store $store, mixed $binId, string $field = 'store_bin_id'): ?int
    {
        if (! $store->has_map) {
            if ($binId !== null && $binId !== '') {
                throw ValidationException::withMessages([
                    $field => __('kardex_hueco_no_permitido'),
                ]);
            }

            return null;
        }

        if ($binId === null || $binId === '') {
            throw ValidationException::withMessages([
                $field => __('kardex_hueco_requerido'),
            ]);
        }

        $bin = StoreBin::query()->find($binId);

        if ($bin === null || (int) $bin->store_id !== (int) $store->id) {
            throw ValidationException::withMessages([
                $field => __('kardex_hueco_no_de_este_almacen'),
            ]);
        }

        if ($bin->status !== StoreBinStatus::Active) {
            throw ValidationException::withMessages([
                $field => __('kardex_hueco_inactivo'),
            ]);
        }

        return $bin->id;
    }

    public function resolveUnit(Product $product): Unit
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
}
