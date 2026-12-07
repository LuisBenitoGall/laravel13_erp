<?php

namespace App\Domains\Admin\Models;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Support\NumberingPatternFormatter;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\NumberingPatternFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Patrón de numeración por company + `doc_type` (motor transversal; R-BD-04/05).
 * Los segmentos son inmutables tras el alta.
 *
 * @property int $id
 * @property int $company_id
 * @property NumberingDocType $doc_type
 * @property string $name
 * @property string $slug
 * @property list<array{type: string, value?: string, width?: int}> $segments
 * @property bool $yearly_reset
 * @property bool $is_default
 * @property NumberingPatternStatus $status
 */
class NumberingPattern extends Model
{
    /** @use HasFactory<NumberingPatternFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'doc_type',
        'name',
        'slug',
        'segments',
        'yearly_reset',
        'is_default',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'doc_type' => NumberingDocType::class,
            'segments' => 'array',
            'yearly_reset' => 'boolean',
            'is_default' => 'boolean',
            'status' => NumberingPatternStatus::class,
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Ejemplo del patrón con secuencia ficticia 1 (no consume contador). */
    public function preview(): string
    {
        return NumberingPatternFormatter::preview($this->segments);
    }

    /**
     * @param  Builder<NumberingPattern>  $query
     */
    public function scopeOfDocType(Builder $query, NumberingDocType $docType): void
    {
        $query->where('doc_type', $docType->value);
    }

    protected static function newFactory(): NumberingPatternFactory
    {
        return NumberingPatternFactory::new();
    }
}
