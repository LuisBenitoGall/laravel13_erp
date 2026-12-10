<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\CustomerPricingMode;

/**
 * Normaliza campos pricing de CustomerProvider sin float (R-BD-02).
 * El % de descuento de ficha ya no vive en el CP (pool de tarifas).
 * Validación (margen obligatorio) permanece en FormRequest.
 */
final class NormalizeCustomerPricing
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{margin_rate: string|null}
     */
    public static function fields(CustomerPricingMode $mode, array $data): array
    {
        return match ($mode) {
            CustomerPricingMode::Margin => [
                'margin_rate' => self::normalizeMargin($data['margin_rate'] ?? null),
            ],
            CustomerPricingMode::Discount, CustomerPricingMode::None => [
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
