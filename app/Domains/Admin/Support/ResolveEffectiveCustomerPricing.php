<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use App\Domains\Admin\Models\CustomerProviderTariff;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use App\Domains\Admin\Models\WorksiteProviderTariff;

/**
 * Ficha de pricing efectiva del cliente comercial.
 * En modo discount: cascada CC×provider → CP → PVP.
 * En modo margin: cascada CC×provider → CP → PVP.
 *
 * @phpstan-type EffectivePricing array{
 *     mode: CustomerPricingMode,
 *     is_pvp: bool,
 *     discount_rates: list<string>|null,
 *     margin_rate: string|null,
 *     tariff_id: int|null,
 *     profit_margin_id: int|null,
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
            return $this->pvpSheet($mode);
        }

        if ($mode === CustomerPricingMode::Discount) {
            if ($worksite !== null) {
                $worksiteTariff = $this->worksiteDefaultTariff($customerProvider, $worksite);
                if ($worksiteTariff !== null) {
                    return [
                        'mode' => $mode,
                        'is_pvp' => false,
                        'discount_rates' => [$worksiteTariff['rate']],
                        'margin_rate' => null,
                        'tariff_id' => $worksiteTariff['id'],
                        'profit_margin_id' => null,
                        'source' => 'worksite',
                    ];
                }
            }

            $customerTariff = $this->customerDefaultTariff($customerProvider);

            if ($customerTariff === null) {
                return $this->pvpSheet($mode);
            }

            return [
                'mode' => $mode,
                'is_pvp' => false,
                'discount_rates' => [$customerTariff['rate']],
                'margin_rate' => null,
                'tariff_id' => $customerTariff['id'],
                'profit_margin_id' => null,
                'source' => 'customer',
            ];
        }

        if ($worksite !== null) {
            $worksiteMargin = $this->worksiteDefaultMargin($customerProvider, $worksite);
            if ($worksiteMargin !== null) {
                return [
                    'mode' => $mode,
                    'is_pvp' => false,
                    'discount_rates' => null,
                    'margin_rate' => $worksiteMargin['rate'],
                    'tariff_id' => null,
                    'profit_margin_id' => $worksiteMargin['id'],
                    'source' => 'worksite',
                ];
            }
        }

        $margin = $this->customerDefaultMargin($customerProvider);

        if ($margin === null) {
            return $this->pvpSheet($mode);
        }

        return [
            'mode' => $mode,
            'is_pvp' => false,
            'discount_rates' => null,
            'margin_rate' => $margin['rate'],
            'tariff_id' => null,
            'profit_margin_id' => $margin['id'],
            'source' => 'customer',
        ];
    }

    /**
     * @return EffectivePricing
     */
    private function pvpSheet(CustomerPricingMode $mode): array
    {
        return [
            'mode' => $mode,
            'is_pvp' => true,
            'discount_rates' => null,
            'margin_rate' => null,
            'tariff_id' => null,
            'profit_margin_id' => null,
            'source' => 'pvp',
        ];
    }

    /**
     * @return array{id: int, rate: string}|null
     */
    private function worksiteDefaultTariff(
        CustomerProvider $customerProvider,
        Worksite $worksite,
    ): ?array {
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

        return [
            'id' => (int) $assignment->tariff->id,
            'rate' => (string) $assignment->tariff->discount_rate,
        ];
    }

    /**
     * @return array{id: int, rate: string}|null
     */
    private function customerDefaultTariff(CustomerProvider $customerProvider): ?array
    {
        $assignment = CustomerProviderTariff::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->where('is_default', true)
            ->with('tariff')
            ->first();

        if ($assignment === null || $assignment->tariff === null) {
            return null;
        }

        return [
            'id' => (int) $assignment->tariff->id,
            'rate' => (string) $assignment->tariff->discount_rate,
        ];
    }

    /**
     * @return array{id: int, rate: string}|null
     */
    private function worksiteDefaultMargin(
        CustomerProvider $customerProvider,
        Worksite $worksite,
    ): ?array {
        $assignment = WorksiteProviderProfitMargin::query()
            ->withoutGlobalScope('current_provider')
            ->where('worksite_id', $worksite->id)
            ->where('provider_id', $customerProvider->provider_id)
            ->where('is_default', true)
            ->with('profitMargin')
            ->first();

        if ($assignment === null || $assignment->profitMargin === null) {
            return null;
        }

        return [
            'id' => (int) $assignment->profitMargin->id,
            'rate' => (string) $assignment->profitMargin->margin_rate,
        ];
    }

    /**
     * @return array{id: int, rate: string}|null
     */
    private function customerDefaultMargin(CustomerProvider $customerProvider): ?array
    {
        $assignment = CustomerProviderProfitMargin::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->where('is_default', true)
            ->with('profitMargin')
            ->first();

        if ($assignment === null || $assignment->profitMargin === null) {
            return null;
        }

        return [
            'id' => (int) $assignment->profitMargin->id,
            'rate' => (string) $assignment->profitMargin->margin_rate,
        ];
    }
}
