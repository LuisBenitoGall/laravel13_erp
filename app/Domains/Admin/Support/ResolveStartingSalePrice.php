<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\StartingSalePriceOrigin;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Support\LookupPremiumProductRate;

/**
 * Motor Fase 4: precio de partida calculado (pactado → ficha → PVP).
 *
 * El `breakdown` es contrato **solo proveedor**; el cliente final consume
 * `resolved_price` (+ moneda). Sin PVP: no lanza excepción.
 *
 * @phpstan-type SalePriceBreakdown array{
 *     base_sale_price?: string|null,
 *     discount_rates?: list<string>|null,
 *     margin_rate?: string|null,
 *     agreed_price?: string|null,
 *     sheet_source?: 'customer'|'worksite'|'pvp'|null
 * }
 * @phpstan-type StartingSalePriceResult array{
 *     resolved_price: string|null,
 *     currency_id: int|null,
 *     origin: StartingSalePriceOrigin,
 *     warning: null|'missing_pvp',
 *     warning_message: string|null,
 *     breakdown: SalePriceBreakdown
 * }
 */
final class ResolveStartingSalePrice
{
    public function __construct(
        private readonly LookupCustomerProductPrice $lookupAgreed,
        private readonly ResolveEffectiveCustomerPricing $resolveSheet,
        private readonly LookupPremiumProductRate $lookupPremium,
    ) {}

    /**
     * @return StartingSalePriceResult
     */
    public function handle(
        Product $product,
        CustomerProvider $customerProvider,
        ?Worksite $worksite = null,
    ): array {
        $product->loadMissing('currentPrice');
        $current = $product->currentPrice;

        if ($current === null) {
            return [
                'resolved_price' => null,
                'currency_id' => null,
                'origin' => StartingSalePriceOrigin::MissingPvp,
                'warning' => 'missing_pvp',
                'warning_message' => __('producto_sin_precio'),
                'breakdown' => [
                    'base_sale_price' => null,
                    'discount_rates' => null,
                    'margin_rate' => null,
                    'agreed_price' => null,
                    'sheet_source' => null,
                ],
            ];
        }

        $pvp = (string) $current->base_sale_price;
        $currencyId = $current->currency_id !== null ? (int) $current->currency_id : null;

        $agreed = $this->lookupAgreed->handle($customerProvider, $product, $worksite);
        if ($agreed !== null) {
            $agreedPrice = bcadd((string) $agreed['row']->price, '0', 3);
            $origin = $agreed['source'] === 'worksite'
                ? StartingSalePriceOrigin::AgreedWorksite
                : StartingSalePriceOrigin::AgreedCustomer;

            return [
                'resolved_price' => $agreedPrice,
                'currency_id' => $currencyId,
                'origin' => $origin,
                'warning' => null,
                'warning_message' => null,
                'breakdown' => [
                    'base_sale_price' => bcadd($pvp, '0', 3),
                    'discount_rates' => null,
                    'margin_rate' => null,
                    'agreed_price' => $agreedPrice,
                    'sheet_source' => null,
                ],
            ];
        }

        $sheet = $this->resolveSheet->handle($customerProvider, $worksite);

        // Discount sin tarifa default → PVP (is_pvp); no aplicar cascada vacía.
        if ($sheet['mode'] === CustomerPricingMode::Discount && ! $sheet['is_pvp']) {
            $rates = $sheet['discount_rates'] ?? [];
            $premiumRate = $this->lookupPremium->tariffRate($sheet['tariff_id'], (int) $product->id);
            if ($premiumRate !== null) {
                $rates = [$premiumRate];
            }
            $resolved = $this->applyDiscountCascade($pvp, $rates);

            return [
                'resolved_price' => $resolved,
                'currency_id' => $currencyId,
                'origin' => StartingSalePriceOrigin::SheetDiscount,
                'warning' => null,
                'warning_message' => null,
                'breakdown' => [
                    'base_sale_price' => bcadd($pvp, '0', 3),
                    'discount_rates' => $rates,
                    'margin_rate' => null,
                    'agreed_price' => null,
                    'sheet_source' => $sheet['source'] === 'pvp' ? 'pvp' : $sheet['source'],
                ],
            ];
        }

        if ($sheet['mode'] === CustomerPricingMode::Margin) {
            $margin = $sheet['margin_rate'] ?? '0';
            $premiumRate = $this->lookupPremium->marginRate($sheet['profit_margin_id'], (int) $product->id);
            if ($premiumRate !== null) {
                $margin = $premiumRate;
            }
            $resolved = $this->applyMarginOnPvp($pvp, $margin);

            return [
                'resolved_price' => $resolved,
                'currency_id' => $currencyId,
                'origin' => StartingSalePriceOrigin::SheetMargin,
                'warning' => null,
                'warning_message' => null,
                'breakdown' => [
                    'base_sale_price' => bcadd($pvp, '0', 3),
                    'discount_rates' => null,
                    'margin_rate' => $margin,
                    'agreed_price' => null,
                    'sheet_source' => $sheet['source'] === 'pvp' ? 'pvp' : $sheet['source'],
                ],
            ];
        }

        $resolvedPvp = bcadd($pvp, '0', 3);

        return [
            'resolved_price' => $resolvedPvp,
            'currency_id' => $currencyId,
            'origin' => StartingSalePriceOrigin::Pvp,
            'warning' => null,
            'warning_message' => null,
            'breakdown' => [
                'base_sale_price' => $resolvedPvp,
                'discount_rates' => null,
                'margin_rate' => null,
                'agreed_price' => null,
                'sheet_source' => 'pvp',
            ],
        ];
    }

    /**
     * @param  list<string>  $rates
     */
    private function applyDiscountCascade(string $pvp, array $rates): string
    {
        $price = bcadd($pvp, '0', 8);

        foreach ($rates as $rate) {
            $factor = bcsub('1', bcdiv((string) $rate, '100', 8), 8);
            $price = bcmul($price, $factor, 8);
        }

        return $this->roundSalePrice($price);
    }

    private function applyMarginOnPvp(string $pvp, string $marginRate): string
    {
        $factor = bcadd('1', bcdiv($marginRate, '100', 8), 8);
        $price = bcmul(bcadd($pvp, '0', 8), $factor, 8);

        return $this->roundSalePrice($price);
    }

    /** Redondeo half-up a 3 decimales (R-BD-02 venta). */
    private function roundSalePrice(string $amount): string
    {
        $negative = bccomp($amount, '0', 8) < 0;
        $abs = $negative ? bcmul($amount, '-1', 8) : $amount;
        $scaled = bcmul($abs, '1000', 8);
        $rounded = bcadd($scaled, '0.5', 0);

        $result = bcdiv($rounded, '1000', 3);

        return $negative ? bcmul($result, '-1', 3) : $result;
    }
}
