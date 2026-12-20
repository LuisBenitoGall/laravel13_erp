<?php

namespace App\Domains\Admin\Models;

use App\Domains\Catalog\Models\ProfitMargin;
use App\Support\Models\Concerns\Auditable;
use App\Support\Tenancy\CurrentCompany;
use Database\Factories\WorksiteProviderProfitMarginFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Asignación de ProfitMargin a un Worksite por provider otorgante (pool N+default).
 *
 * Aislamiento: global scope `provider_id` = CurrentCompany (no BelongsToCompany
 * sobre worksite — el CC puede ser de la contraparte).
 *
 * @property int $id
 * @property int $worksite_id
 * @property int $provider_id
 * @property int $profit_margin_id
 * @property bool $is_default
 */
class WorksiteProviderProfitMargin extends Model
{
    /** @use HasFactory<WorksiteProviderProfitMarginFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'worksite_id',
        'provider_id',
        'profit_margin_id',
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

    /** @return BelongsTo<ProfitMargin, $this> */
    public function profitMargin(): BelongsTo
    {
        return $this->belongsTo(ProfitMargin::class);
    }

    protected static function newFactory(): WorksiteProviderProfitMarginFactory
    {
        return WorksiteProviderProfitMarginFactory::new();
    }
}
