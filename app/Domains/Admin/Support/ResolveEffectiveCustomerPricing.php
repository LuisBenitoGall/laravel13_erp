<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;

/**
 * Ficha de pricing efectiva del cliente comercial (solo CustomerProvider; Worksite no
 * aporta rates).
 *
 * @phpstan-type EffectivePricing array{
 *     mode: CustomerPricingMode,
 *     is_pvp: bool,
 *     discount_rates: list<string>|null,
 *     margin_rate: string|null,
 *     source: 'pvp'|'customer'
 * }
 */
final class ResolveEffectiveCustomerPricing
{
    /**
     * @return EffectivePricing
     */
    public function handle(CustomerProvider $customerProvider): array
    {
        $mode = $customerProvider->pricing_mode;

        if ($mode === CustomerPricingMode::None) {
            return [
                'mode' => $mode,
                'is_pvp' => true,
                'discount_rates' => null,
                'margin_rate' => null,
                'source' => 'pvp',
            ];
        }

        if ($mode === CustomerPricingMode::Discount) {
            return [
                'mode' => $mode,
                'is_pvp' => false,
                'discount_rates' => $this->stringifyRates($customerProvider->discount_rates ?? []),
                'margin_rate' => null,
                'source' => 'customer',
            ];
        }

        return [
            'mode' => $mode,
            'is_pvp' => false,
            'discount_rates' => null,
            'margin_rate' => $customerProvider->margin_rate !== null
                ? (string) $customerProvider->margin_rate
                : null,
            'source' => 'customer',
        ];
    }

    /**
     * @param  list<float|int|string>  $rates
     * @return list<string>
     */
    private function stringifyRates(array $rates): array
    {
        return array_map(static fn (mixed $rate): string => (string) $rate, $rates);
    }
}
