<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use App\Domains\Admin\Models\CustomerProviderTariff;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;

/**
 * Ficha de pricing efectiva del cliente comercial.
 * En modo discount: cascada CC×provider → CP → PVP.
 * En modo margin: % desde margen default del pool CP.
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
            if ($worksite !== null) {
                $worksiteRate = $this->worksiteDefaultDiscountRate($customerProvider, $worksite);
                if ($worksiteRate !== null) {
                    return [
                        'mode' => $mode,
                        'is_pvp' => false,
                        'discount_rates' => [$worksiteRate],
                        'margin_rate' => null,
                        'source' => 'worksite',
                    ];
                }
            }

            $customerRate = $this->customerDefaultDiscountRate($customerProvider);

            if ($customerRate === null) {
                return [
                    'mode' => $mode,
                    'is_pvp' => true,
                    'discount_rates' => null,
                    'margin_rate' => null,
                    'source' => 'pvp',
                ];
            }

            return [
                'mode' => $mode,
                'is_pvp' => false,
                'discount_rates' => [$customerRate],
                'margin_rate' => null,
                'source' => 'customer',
            ];
        }

        $marginRate = $this->customerDefaultMarginRate($customerProvider);

        if ($marginRate === null) {
            return [
                'mode' => $mode,
                'is_pvp' => true,
                'discount_rates' => null,
                'margin_rate' => null,
                'source' => 'pvp',
            ];
        }

        return [
            'mode' => $mode,
            'is_pvp' => false,
            'discount_rates' => null,
            'margin_rate' => $marginRate,
            'source' => 'customer',
        ];
    }

    private function worksiteDefaultDiscountRate(
        CustomerProvider $customerProvider,
        Worksite $worksite,
    ): ?string {
        $assignment = WorksiteProviderTariff::query()
            ->withoutGlobalScope('current_provider')
            ->where('worksite_id', $worksite->id)
            ->where('provider_id', $customerProvider->provider_id)
            ->where('is_default', true)
            ->with('tariff')
            ->first();

        if ($assignment === null || $assignment->tariff === null) {
            return null;
        }

        return (string) $assignment->tariff->discount_rate;
    }

    private function customerDefaultDiscountRate(CustomerProvider $customerProvider): ?string
    {
        $assignment = CustomerProviderTariff::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->where('is_default', true)
            ->with('tariff')
            ->first();

        if ($assignment === null || $assignment->tariff === null) {
            return null;
        }

        return (string) $assignment->tariff->discount_rate;
    }

    private function customerDefaultMarginRate(CustomerProvider $customerProvider): ?string
    {
        $assignment = CustomerProviderProfitMargin::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->where('is_default', true)
            ->with('profitMargin')
            ->first();

        if ($assignment === null || $assignment->profitMargin === null) {
            return null;
        }

        return (string) $assignment->profitMargin->margin_rate;
    }
}
