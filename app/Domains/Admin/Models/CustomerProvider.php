<?php

namespace App\Domains\Admin\Models;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\CustomerProviderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vínculo comercial tenant (provider) → Company cliente (slice pricing Fase 1).
 *
 * @property int $id
 * @property int $provider_id
 * @property int $customer_id
 * @property CustomerPricingMode $pricing_mode
 * @property list<float|int|string>|null $discount_rates
 * @property string|null $margin_rate
 */
class CustomerProvider extends Model
{
    /** @use HasFactory<CustomerProviderFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'provider_id',
        'customer_id',
        'pricing_mode',
        'discount_rates',
        'margin_rate',
    ];

    protected function companyIdColumn(): string
    {
        return 'provider_id';
    }

    protected function casts(): array
    {
        return [
            'pricing_mode' => CustomerPricingMode::class,
            'discount_rates' => 'array',
            'margin_rate' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'provider_id');
    }

    /** @return BelongsTo<Company, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'customer_id');
    }

    /** @return HasMany<Worksite, $this> */
    public function worksites(): HasMany
    {
        return $this->hasMany(Worksite::class);
    }

    protected static function newFactory(): CustomerProviderFactory
    {
        return CustomerProviderFactory::new();
    }
}
