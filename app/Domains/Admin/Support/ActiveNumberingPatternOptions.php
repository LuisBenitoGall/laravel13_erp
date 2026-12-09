<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\NumberingPattern;

/** Opciones de Select: patrones Active del `doc_type` en la company de sesión (default primero). */
final class ActiveNumberingPatternOptions
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public static function for(NumberingDocType $docType): array
    {
        return NumberingPattern::query()
            ->ofDocType($docType)
            ->where('status', NumberingPatternStatus::Active)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'segments'])
            ->map(fn (NumberingPattern $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name.' ('.$row->preview().')',
            ])
            ->values()
            ->all();
    }
}
