<?php

namespace App\Domains\Admin\Enums;

/**
 * Tipos de segmento de `numbering_patterns.segments` (JSON, R-BD-04).
 * Tipos futuros (`serie`, …) se añaden aquí con su change.
 */
enum NumberingSegmentType: string
{
    case Text = 'text';
    case Digits = 'digits';
    case Year = 'year';
}
