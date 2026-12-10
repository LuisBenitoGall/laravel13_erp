<?php

namespace App\Domains\Admin\Models;

use App\Domains\Catalog\Models\Tariff;
use App\Support\Models\Concerns\Auditable;
use App\Support\Tenancy\CurrentCompany;
use Database\Factories\CustomerProviderTariffFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Asignación de Tariff del maestro Catalog a un CustomerProvider (pool N+default).
 *
 * Sin BelongsToCompany / sin company_id propio: aislamiento vía CP.provider_id
 * (misma excepción R-TEN-02 que CustomerProductPrice).
 *
 * @property int $id
 * @property int $customer_provider_id
 * @property int $tariff_id
 * @property bool $is_default
 */
class CustomerProviderTariff extends Model
{
    /** @use HasFactory<CustomerProviderTariffFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_provider_id',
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

    /** @return BelongsTo<Tariff, $this> */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    protected static function newFactory(): CustomerProviderTariffFactory
    {
        return CustomerProviderTariffFactory::new();
    }
}
