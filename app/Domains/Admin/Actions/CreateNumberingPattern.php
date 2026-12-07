<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Enums\NumberingSegmentType;
use App\Domains\Admin\Models\NumberingPattern;
use App\Support\Strings\UniqueSlug;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;

class CreateNumberingPattern
{
    public function __construct(
        private readonly MarkDefaultNumberingPattern $markDefault,
    ) {}

    /** @param  array<string, mixed>  $data */
    public function handle(NumberingDocType $docType, array $data): NumberingPattern
    {
        return DB::transaction(function () use ($docType, $data): NumberingPattern {
            $companyId = app(CurrentCompany::class)->id();

            $data['doc_type'] = $docType->value;
            $data['slug'] = UniqueSlug::from(
                (string) ($data['name'] ?? ''),
                fn (string $slug): bool => NumberingPattern::query()
                    ->where('company_id', $companyId)
                    ->where('doc_type', $docType->value)
                    ->where('slug', $slug)
                    ->exists(),
            );
            /** @var array<int, array<string, mixed>> $segments */
            $segments = $data['segments'] ?? [];
            $data['segments'] = self::normalizeSegments($segments);
            // Reservado para documentos con reinicio anual; los productos no reinician.
            $data['yearly_reset'] = false;
            $data['is_default'] = (bool) ($data['is_default'] ?? false);
            $data['status'] ??= NumberingPatternStatus::Inactive->value;

            $pattern = NumberingPattern::query()->create($data);

            if ($pattern->is_default) {
                $this->markDefault->handle($pattern);
            }

            return $pattern;
        });
    }

    /**
     * Conserva solo las claves de cada tipo (D2).
     *
     * @param  array<int, array<string, mixed>>  $segments
     * @return list<array{type: string, value?: string, width?: int}>
     */
    private static function normalizeSegments(array $segments): array
    {
        $normalized = [];

        foreach ($segments as $segment) {
            $type = NumberingSegmentType::from((string) $segment['type']);

            $normalized[] = match ($type) {
                NumberingSegmentType::Text => ['type' => $type->value, 'value' => (string) $segment['value']],
                NumberingSegmentType::Digits => ['type' => $type->value, 'width' => (int) $segment['width']],
                NumberingSegmentType::Year => ['type' => $type->value],
            };
        }

        return $normalized;
    }
}
