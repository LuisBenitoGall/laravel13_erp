<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Models\Lot;
use Illuminate\Validation\ValidationException;

/**
 * Normalización y reglas de código de lote (D5).
 */
final class LotCode
{
    public const PATTERN = '/^[A-Za-z0-9_-]{1,50}$/';

    public static function normalize(mixed $code): string
    {
        return trim((string) $code);
    }

    public static function isReserved(string $code): bool
    {
        return $code === Lot::STARTUP_CODE;
    }

    public static function isValidFormat(string $code): bool
    {
        return preg_match(self::PATTERN, $code) === 1;
    }

    public static function assertManual(string $code, string $field = 'code'): void
    {
        if (self::isReserved($code)) {
            throw ValidationException::withMessages([
                $field => __('kardex_lote_codigo_reservado'),
            ]);
        }

        if (! self::isValidFormat($code)) {
            throw ValidationException::withMessages([
                $field => __('kardex_lote_codigo_invalido'),
            ]);
        }
    }
}
