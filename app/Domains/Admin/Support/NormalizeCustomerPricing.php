<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;

/**
 * Normaliza campos pricing de CustomerProvider (D3/D4/D5) sin float (R-BD-02).
 * Validación (lista ≥1, margen obligatorio) permanece en FormRequest.
 */
final class NormalizeCustomerPricing
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{discount_rates: list<string>, margin_rate: string|null}
     */
    public static function fields(CustomerPricingMode $mode, array $data): array
    {
        return match ($mode) {
            CustomerPricingMode::Discount => [
                'discount_rates' => self::normalizeRates($data['discount_rates'] ?? []),
                'margin_rate' => null,
            ],
            CustomerPricingMode::Margin => [
                'discount_rates' => [],
                'margin_rate' => self::normalizeMargin($data['margin_rate'] ?? null),
            ],
            CustomerPricingMode::None => [
                'discount_rates' => [],
                'margin_rate' => null,
            ],
        };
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

    /**
     * @return list<string>
     */
    private static function normalizeRates(mixed $rates): array
    {
        if (! is_array($rates)) {
            return [];
        }

        $normalized = [];
        foreach ($rates as $rate) {
            $normalized[] = self::normalizePercent($rate);
        }

        return $normalized;
    }

    private static function normalizeMargin(mixed $raw): ?string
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
