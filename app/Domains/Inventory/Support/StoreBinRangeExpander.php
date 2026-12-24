<?php

namespace App\Domains\Inventory\Support;

use Illuminate\Validation\ValidationException;

/**
 * Expansión de rangos desde–hasta y producto cartesiano de huecos.
 */
final class StoreBinRangeExpander
{
    public const MAX_BATCH = 2000;

    public const SAMPLE_LIMIT = 8;

    /**
     * @param  array{separator: string, segments: list<string>}  $template
     * @param  array<string, mixed>  $ranges
     * @return list<string>
     */
    public static function expandCodes(string $zoneCode, array $template, array $ranges): array
    {
        $expanded = [];
        $count = 1;

        foreach ($template['segments'] as $segment) {
            $range = $ranges[$segment] ?? null;

            if (! is_array($range)) {
                throw ValidationException::withMessages([
                    'ranges.'.$segment => __('hueco_tramos_incompletos'),
                ]);
            }

            $values = self::expandRange(
                is_string($range['from'] ?? null) ? $range['from'] : '',
                is_string($range['to'] ?? null) ? $range['to'] : '',
                $segment,
            );

            $count *= count($values);

            if ($count > self::MAX_BATCH) {
                throw ValidationException::withMessages([
                    'ranges' => __('hueco_tanda_demasiado_grande'),
                ]);
            }

            $expanded[$segment] = $values;
        }

        $codes = [];

        foreach (self::cartesian($template['segments'], $expanded) as $segments) {
            $codes[] = StoreMapTemplate::composeBinCode($zoneCode, $template, $segments);
        }

        return $codes;
    }

    /**
     * @return list<string>
     */
    public static function expandRange(string $from, string $to, string $segment): array
    {
        $from = StoreMapTemplate::normalizeCode($from);
        $to = StoreMapTemplate::normalizeCode($to);

        if (preg_match('/^[A-Z]$/', $from) === 1 && preg_match('/^[A-Z]$/', $to) === 1) {
            if ($from > $to) {
                throw ValidationException::withMessages([
                    'ranges.'.$segment => __('hueco_rango_invalido'),
                ]);
            }

            $values = [];

            for ($code = ord($from); $code <= ord($to); $code++) {
                $values[] = chr($code);
            }

            return $values;
        }

        if (preg_match('/^\d+$/', $from) === 1 && preg_match('/^\d+$/', $to) === 1) {
            if (strlen($from) !== strlen($to) || $from > $to) {
                throw ValidationException::withMessages([
                    'ranges.'.$segment => __('hueco_rango_invalido'),
                ]);
            }

            $width = strlen($from);
            $start = (int) $from;
            $end = (int) $to;
            $values = [];

            for ($number = $start; $number <= $end; $number++) {
                $values[] = str_pad((string) $number, $width, '0', STR_PAD_LEFT);
            }

            return $values;
        }

        throw ValidationException::withMessages([
            'ranges.'.$segment => __('hueco_rango_invalido'),
        ]);
    }

    /**
     * @param  list<string>  $segments
     * @param  array<string, list<string>>  $expanded
     * @return list<array<string, string>>
     */
    private static function cartesian(array $segments, array $expanded): array
    {
        $rows = [[]];

        foreach ($segments as $segment) {
            $next = [];

            foreach ($rows as $row) {
                foreach ($expanded[$segment] as $value) {
                    $next[] = [...$row, $segment => $value];
                }
            }

            $rows = $next;
        }

        return $rows;
    }
}
