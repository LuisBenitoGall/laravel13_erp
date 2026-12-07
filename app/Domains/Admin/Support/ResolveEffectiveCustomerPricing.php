<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;

/**
 * Resuelve pricing efectivo cliente + obra (Fase 2; sin enganche a pedido).
 *
 * @phpstan-type EffectivePricing array{
 *     mode: CustomerPricingMode,
 *     is_pvp: bool,
 *     discount_rates: list<string>|null,
 *     margin_rate: string|null,
 *     source: 'pvp'|'customer'|'worksite'
 * }
 */
final class ResolveEffectiveCustomerPricing
{
    /**
     * @return EffectivePricing
     */
    public function handle(CustomerProvider $customerProvider, ?Worksite $worksite = null): array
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
            if ($worksite !== null && $this->hasDiscountOverride($worksite)) {
                return [
                    'mode' => $mode,
                    'is_pvp' => false,
                    'discount_rates' => $this->stringifyRates($worksite->discount_rates ?? []),
                    'margin_rate' => null,
                    'source' => 'worksite',
                ];
            }

            return [
                'mode' => $mode,
                'is_pvp' => false,
                'discount_rates' => $this->stringifyRates($customerProvider->discount_rates ?? []),
                'margin_rate' => null,
                'source' => 'customer',
            ];
        }

        if ($worksite !== null && $worksite->margin_rate !== null && $worksite->margin_rate !== '') {
            return [
                'mode' => $mode,
                'is_pvp' => false,
                'discount_rates' => null,
                'margin_rate' => (string) $worksite->margin_rate,
                'source' => 'worksite',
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

    private function hasDiscountOverride(Worksite $worksite): bool
    {
        $rates = $worksite->discount_rates;

        return is_array($rates) && $rates !== [];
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
