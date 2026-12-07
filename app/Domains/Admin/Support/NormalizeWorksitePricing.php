<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;

/**
 * Normaliza overrides opcionales de Worksite según el modo del cliente.
 * Unset = null en discount_rates y margin_rate.
 */
final class NormalizeWorksitePricing
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{discount_rates: list<string>|null, margin_rate: string|null}
     */
    public static function fields(CustomerPricingMode $customerMode, array $data): array
    {
        return match ($customerMode) {
            CustomerPricingMode::None => [
                'discount_rates' => null,
                'margin_rate' => null,
            ],
            CustomerPricingMode::Discount => [
                'discount_rates' => self::normalizeOptionalRates($data['discount_rates'] ?? null),
                'margin_rate' => null,
            ],
            CustomerPricingMode::Margin => [
                'discount_rates' => null,
                'margin_rate' => self::normalizeOptionalMargin($data['margin_rate'] ?? null),
            ],
        };
    }

    /**
     * @return list<string>|null
     */
    private static function normalizeOptionalRates(mixed $rates): ?array
    {
        if ($rates === null || $rates === '' || $rates === []) {
            return null;
        }

        if (! is_array($rates)) {
            return null;
        }

        $normalized = [];
        foreach ($rates as $rate) {
            if ($rate === null || $rate === '') {
                continue;
            }
            $normalized[] = self::normalizePercent($rate);
        }

        return $normalized === [] ? null : $normalized;
    }

    private static function normalizeOptionalMargin(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        return self::normalizePercent($raw);
    }

    private static function normalizePercent(mixed $raw): string
    {
        $asString = is_string($raw) ? trim($raw) : (string) $raw;
        $asString = str_replace(',', '.', $asString);

        return bcadd($asString, '0', 4);
    }
}
