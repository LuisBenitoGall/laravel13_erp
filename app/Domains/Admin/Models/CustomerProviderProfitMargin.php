<?php

namespace App\Domains\Admin\Models;

use App\Domains\Catalog\Models\ProfitMargin;
use App\Support\Models\Concerns\Auditable;
use App\Support\Tenancy\CurrentCompany;
use Database\Factories\CustomerProviderProfitMarginFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Asignación de ProfitMargin del maestro Catalog a un CustomerProvider (pool N+default).
 *
 * Sin BelongsToCompany / sin company_id propio: aislamiento vía CP.provider_id
 * (misma excepción R-TEN-02 que CustomerProviderTariff).
 *
 * @property int $id
 * @property int $customer_provider_id
 * @property int $profit_margin_id
 * @property bool $is_default
 */
class CustomerProviderProfitMargin extends Model
{
    /** @use HasFactory<CustomerProviderProfitMarginFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_provider_id',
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
            static::applyCurrentProviderConstraint($builder);
        });
    }

    /** @param  Builder<static>  $builder */
    protected static function applyCurrentProviderConstraint(Builder $builder): void
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId === null) {
            return;
        }

        $builder->whereHas('customerProvider', function (Builder $query) use ($companyId): void {
            $query->withoutGlobalScopes()->where('provider_id', $companyId);
        });
    }

    public function belongsToCurrentProvider(): bool
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId === null) {
            return false;
        }

        $this->loadMissing('customerProvider');

        return $this->customerProvider !== null
            && (int) $this->customerProvider->provider_id === $companyId;
    }

    /** @return BelongsTo<CustomerProvider, $this> */
    public function customerProvider(): BelongsTo
    {
        return $this->belongsTo(CustomerProvider::class);
    }

    /** @return BelongsTo<ProfitMargin, $this> */
    public function profitMargin(): BelongsTo
    {
        return $this->belongsTo(ProfitMargin::class);
    }

    protected static function newFactory(): CustomerProviderProfitMarginFactory
    {
        return CustomerProviderProfitMarginFactory::new();
    }
}
