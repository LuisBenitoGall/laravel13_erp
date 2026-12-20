<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\TariffFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tarifa de venta de la company en sesión (maestro; asignación CP/CC = futuro).
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $discount_rate
 * @property TariffStatus $status
 */
class Tariff extends Model
{
    /** @use HasFactory<TariffFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'discount_rate',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'discount_rate' => 'decimal:4',
            'status' => TariffStatus::class,
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return HasMany<TariffProductExclusion, $this> */
    public function tariffProductExclusions(): HasMany
    {
        return $this->hasMany(TariffProductExclusion::class);
    }

    protected static function newFactory(): TariffFactory
    {
        return TariffFactory::new();
    }
}
