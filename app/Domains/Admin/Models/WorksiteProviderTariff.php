<?php

namespace App\Domains\Admin\Models;

use App\Domains\Catalog\Models\Tariff;
use App\Support\Models\Concerns\Auditable;
use App\Support\Tenancy\CurrentCompany;
use Database\Factories\WorksiteProviderTariffFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Asignación de Tariff a un Worksite por provider otorgante (pool N+default).
 *
 * Aislamiento: global scope `provider_id` = CurrentCompany (no BelongsToCompany
 * sobre worksite — el CC puede ser de la contraparte).
 *
 * @property int $id
 * @property int $worksite_id
 * @property int $provider_id
 * @property int $tariff_id
 * @property bool $is_default
 */
class WorksiteProviderTariff extends Model
{
    /** @use HasFactory<WorksiteProviderTariffFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'worksite_id',
        'provider_id',
        'tariff_id',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('current_provider', function (Builder $builder): void {
            $companyId = app(CurrentCompany::class)->id();

            if ($companyId === null) {
                return;
            }

            $builder->where('provider_id', $companyId);
        });
    }

    public function belongsToCurrentProvider(): bool
    {
        $companyId = app(CurrentCompany::class)->id();

        return $companyId !== null && (int) $this->provider_id === $companyId;
    }

    /** @return BelongsTo<Worksite, $this> */
    public function worksite(): BelongsTo
    {
        return $this->belongsTo(Worksite::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'provider_id');
    }

    /** @return BelongsTo<Tariff, $this> */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    protected static function newFactory(): WorksiteProviderTariffFactory
    {
        return WorksiteProviderTariffFactory::new();
    }
}
