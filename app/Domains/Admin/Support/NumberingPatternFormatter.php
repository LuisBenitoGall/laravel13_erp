<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\NumberingSegmentType;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Renderiza los segmentos JSON de un NumberingPattern (D2). `year` es literal del
 * año de emisión: no reinicia la secuencia (eso sería `period` / `yearly_reset`).
 */
final class NumberingPatternFormatter
{
    /**
     * @param  array<int, array<string, mixed>>  $segments
     */
    public static function format(array $segments, int $sequence, DateTimeInterface $date): string
    {
        $formatted = '';

        foreach ($segments as $segment) {
            $type = NumberingSegmentType::tryFrom((string) ($segment['type'] ?? ''));

            $formatted .= match ($type) {
                NumberingSegmentType::Text => (string) ($segment['value'] ?? ''),
                NumberingSegmentType::Digits => str_pad(
                    (string) $sequence,
                    max(1, (int) ($segment['width'] ?? 1)),
                    '0',
                    STR_PAD_LEFT,
                ),
                NumberingSegmentType::Year => $date->format('Y'),
                null => throw new InvalidArgumentException(
                    sprintf('Unsupported numbering segment type [%s].', (string) ($segment['type'] ?? '')),
                ),
            };
        }

        return $formatted;
    }

    /**
     * Ejemplo con secuencia ficticia 1 (preview ≠ emisión real).
     *
     * @param  array<int, array<string, mixed>>  $segments
     */
    public static function preview(array $segments, ?DateTimeInterface $date = null): string
    {
        return self::format($segments, 1, $date ?? now());
    }
}
