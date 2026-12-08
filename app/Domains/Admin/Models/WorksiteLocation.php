<?php

namespace App\Domains\Admin\Models;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\WorksiteLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Dirección (N) de un centro de coste (≠ dirección embebida 1:1 de Workplace).
 * `company_id` denormalizado del Worksite padre; `featured` ≤1 por Worksite.
 *
 * @property int $id
 * @property int $company_id
 * @property int $worksite_id
 * @property string $address
 * @property string|null $cp
 * @property int|null $town_id
 * @property bool $featured
 * @property WorksiteLocationStatus $status
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class WorksiteLocation extends Model
{
    /** @use HasFactory<WorksiteLocationFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'worksite_id',
        'address',
        'cp',
        'town_id',
        'featured',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'status' => WorksiteLocationStatus::class,
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Worksite, $this> */
    public function worksite(): BelongsTo
    {
        return $this->belongsTo(Worksite::class);
    }

    /** @return BelongsTo<Town, $this> */
    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class);
    }

    protected static function newFactory(): WorksiteLocationFactory
    {
        return WorksiteLocationFactory::new();
    }
}
