<?php

namespace App\Domains\Inventory\Support;

/**
 * Cubicaje: L×A×H a 3 decimales y flag manual (design D7).
 */
final class StoreUsableVolume
{
    public static function filled(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }

    public static function hasAllMeasures(mixed $length, mixed $width, mixed $height): bool
    {
        return self::filled($length) && self::filled($width) && self::filled($height);
    }

    public static function product(mixed $length, mixed $width, mixed $height): ?string
    {
        if (! self::hasAllMeasures($length, $width, $height)) {
            return null;
        }

        $raw = bcmul(bcmul(self::normalize($length), self::normalize($width), 6), self::normalize($height), 6);

        return self::round3($raw);
    }

    public static function equals(?string $left, ?string $right): bool
    {
        if ($left === null || $right === null) {
            return $left === $right;
        }

        return bccomp(self::normalize($left), self::normalize($right), 3) === 0;
    }

    public static function measuresChanged(mixed $from, mixed $to): bool
    {
        $left = self::filled($from) ? self::normalize($from) : null;
        $right = self::filled($to) ? self::normalize($to) : null;

        if ($left === null || $right === null) {
            return $left !== $right;
        }

        return bccomp($left, $right, 3) !== 0;
    }

    public static function normalize(mixed $value): string
    {
        return self::round3((string) $value);
    }

    private static function round3(string $value): string
    {
        return bcadd($value, '0.0005', 3);
    }
}
