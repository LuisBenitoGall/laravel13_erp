<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use App\Domains\Catalog\Models\TariffProductExclusion;

/**
 * Lookup Catalog: % Premium del maestro×producto (null si no hay fila viva).
 */
final class LookupPremiumProductRate
{
    public function tariffRate(?int $tariffId, int $productId): ?string
    {
        if ($tariffId === null) {
            return null;
        }

        $row = TariffProductExclusion::query()
            ->where('tariff_id', $tariffId)
            ->where('product_id', $productId)
            ->first();

        return $row !== null ? (string) $row->discount_rate : null;
    }

    public function marginRate(?int $profitMarginId, int $productId): ?string
    {
        if ($profitMarginId === null) {
            return null;
        }

        $row = ProfitMarginProductExclusion::query()
            ->where('profit_margin_id', $profitMarginId)
            ->where('product_id', $productId)
            ->first();

        return $row !== null ? (string) $row->margin_rate : null;
    }
}
