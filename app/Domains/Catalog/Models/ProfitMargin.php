<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\ProfitMarginFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Margen de beneficio de la company en sesión (maestro; asignación N+default a CP y CC×provider = hecha).
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $margin_rate
 * @property ProfitMarginStatus $status
 */
class ProfitMargin extends Model
{
    /** @use HasFactory<ProfitMarginFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'margin_rate',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'margin_rate' => 'decimal:4',
            'status' => ProfitMarginStatus::class,
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return HasMany<ProfitMarginProductExclusion, $this> */
    public function profitMarginProductExclusions(): HasMany
    {
        return $this->hasMany(ProfitMarginProductExclusion::class);
    }

    protected static function newFactory(): ProfitMarginFactory
    {
        return ProfitMarginFactory::new();
    }
}
