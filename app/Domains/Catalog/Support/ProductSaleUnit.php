<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use RuntimeException;

/**
 * Resuelve la UoM de venta: preferida del producto → Unit global default.
 */
final class ProductSaleUnit
{
    public static function resolve(Product $product): Unit
    {
        $preferred = $product->preferredUnit();
        if ($preferred !== null) {
            return $preferred;
        }

        $globalDefault = Unit::query()
            ->where('is_default', true)
            ->first();

        if ($globalDefault !== null) {
            return $globalDefault;
        }

        throw new RuntimeException(
            'No hay unidad de venta: el producto no tiene preferida y falta Unit is_default.',
        );
    }
}
