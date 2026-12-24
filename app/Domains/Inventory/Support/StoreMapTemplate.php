<?php

namespace App\Domains\Inventory\Support;

use Illuminate\Validation\ValidationException;

/**
 * Plantilla JSON y códigos del mapa interno (design D4).
 */
final class StoreMapTemplate
{
    public const SEPARATOR = '-';

    /** @var list<string> */
    public const CANONICAL_SEGMENTS = ['aisle', 'rack', 'level', 'slot'];

    public const SEGMENT_PATTERN = '/^[A-Z0-9]{1,16}$/';

    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    public static function assertZoneCode(string $code): void
    {
        if (preg_match(self::SEGMENT_PATTERN, $code) !== 1) {
            throw ValidationException::withMessages([
                'code' => __('zona_codigo_invalido'),
            ]);
        }
    }

    /**
     * @return array{separator: string, segments: list<string>}
     */
    public static function assertValid(mixed $template): array
    {
        if (! is_array($template)) {
            throw ValidationException::withMessages([
                'template' => __('zona_plantilla_invalida'),
            ]);
        }

        $separator = $template['separator'] ?? null;
        $segments = $template['segments'] ?? null;

        if ($separator !== self::SEPARATOR || ! is_array($segments)) {
            throw ValidationException::withMessages([
                'template' => __('zona_plantilla_invalida'),
            ]);
        }

        $normalized = [];

        foreach ($segments as $segment) {
            if (! is_string($segment) || ! in_array($segment, self::CANONICAL_SEGMENTS, true)) {
                throw ValidationException::withMessages([
                    'template' => __('zona_plantilla_invalida'),
                ]);
            }

            $normalized[] = $segment;
        }

        $count = count($normalized);

        if ($count < 1 || $count > 4 || count(array_unique($normalized)) !== $count) {
            throw ValidationException::withMessages([
                'template' => __('zona_plantilla_invalida'),
            ]);
        }

        $canonicalOrder = array_values(array_filter(
            self::CANONICAL_SEGMENTS,
            fn (string $segment): bool => in_array($segment, $normalized, true),
        ));

        if ($canonicalOrder !== $normalized) {
            throw ValidationException::withMessages([
                'template' => __('zona_plantilla_invalida'),
            ]);
        }

        return [
            'separator' => self::SEPARATOR,
            'segments' => $normalized,
        ];
    }

    /**
     * Compone el código completo: zona + tramos en el orden de la plantilla.
     *
     * @param  array{separator: string, segments: list<string>}  $template
     * @param  array<string, mixed>  $segments
     */
    public static function composeBinCode(string $zoneCode, array $template, array $segments): string
    {
        $parts = [self::normalizeCode($zoneCode)];

        foreach ($template['segments'] as $segment) {
            $raw = $segments[$segment] ?? null;

            if (! is_string($raw) || trim($raw) === '') {
                throw ValidationException::withMessages([
                    'segments' => __('hueco_tramos_incompletos'),
                ]);
            }

            $value = self::normalizeCode($raw);

            if (preg_match(self::SEGMENT_PATTERN, $value) !== 1) {
                throw ValidationException::withMessages([
                    'segments' => __('hueco_codigo_incoherente'),
                ]);
            }

            $parts[] = $value;
        }

        return implode(self::SEPARATOR, $parts);
    }

    /**
     * @param  array{separator: string, segments: list<string>}  $template
     */
    public static function assertBinCode(string $binCode, string $zoneCode, array $template): void
    {
        $parts = explode(self::SEPARATOR, $binCode);
        $expectedCount = 1 + count($template['segments']);

        if (count($parts) !== $expectedCount || $parts[0] !== $zoneCode) {
            throw ValidationException::withMessages([
                'code' => __('hueco_codigo_incoherente'),
            ]);
        }

        foreach (array_slice($parts, 1) as $part) {
            if (preg_match(self::SEGMENT_PATTERN, $part) !== 1) {
                throw ValidationException::withMessages([
                    'code' => __('hueco_codigo_incoherente'),
                ]);
            }
        }
    }
}
