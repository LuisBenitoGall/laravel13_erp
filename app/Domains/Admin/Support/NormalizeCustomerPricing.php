<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;

/**
 * Normaliza campos pricing de CustomerProvider.
 * El % de descuento y de margen de ficha viven en pools (tarifas / profit margins).
 */
final class NormalizeCustomerPricing
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{}
     */
    public static function fields(CustomerPricingMode $mode, array $data): array
    {
        unset($data, $mode);

        return [];
    }

    public static function resolveMode(mixed $raw): CustomerPricingMode
    {
        if ($raw instanceof CustomerPricingMode) {
            return $raw;
        }

        if (is_string($raw) && $raw !== '') {
            return CustomerPricingMode::from($raw);
        }

        return CustomerPricingMode::None;
    }
}
