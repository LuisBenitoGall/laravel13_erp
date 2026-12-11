<?php

namespace App\Domains\Admin\Models;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use App\Support\Tenancy\CurrentCompany;
use Database\Factories\CustomerProviderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vínculo comercial tenant (provider) → Company cliente (slice pricing Fase 1).
 *
 * Códigos bilaterales: `customer_*` los fija el proveedor de la fila (`provider_id`)
 * y `provider_*` el cliente (`customer_id`). Por lado, código nuevo XOR legacy;
 * con FK de patrón el código está emitido y es inmutable.
 *
 * @property int $id
 * @property int $provider_id
 * @property int $customer_id
 * @property bool $b2b
 * @property bool $b2c
 * @property CustomerPricingMode $pricing_mode
 * @property string|null $customer_code
 * @property int|null $customer_numbering_pattern_id
 * @property string|null $legacy_customer_code
 * @property string|null $provider_code
 * @property int|null $provider_numbering_pattern_id
 * @property string|null $legacy_provider_code
 */
class CustomerProvider extends Model
{
    /** @use HasFactory<CustomerProviderFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'provider_id',
        'customer_id',
        'b2b',
        'b2c',
        'pricing_mode',
    ];

    protected function companyIdColumn(): string
    {
        return 'provider_id';
    }

    protected function casts(): array
    {
        return [
            'b2b' => 'boolean',
            'b2c' => 'boolean',
            'pricing_mode' => CustomerPricingMode::class,
            'customer_numbering_pattern_id' => 'integer',
            'provider_numbering_pattern_id' => 'integer',
        ];
    }

    /** La company de sesión es el comprador de esta fila (listado Proveedores). */
    public function isCustomerOfCurrentCompany(): bool
    {
        $companyId = app(CurrentCompany::class)->id();

        return $companyId !== null && (int) $this->customer_id === $companyId;
    }

    /** Código con el que el proveedor identifica al cliente: nuevo → legacy → id de la Company cliente. */
    public function effectiveCustomerCode(): string
    {
        return (string) ($this->customer_code ?? $this->legacy_customer_code ?? $this->customer_id);
    }

    /** Código con el que el cliente identifica al proveedor: nuevo → legacy → id de la Company proveedora. */
    public function effectiveProviderCode(): string
    {
        return (string) ($this->provider_code ?? $this->legacy_provider_code ?? $this->provider_id);
    }

    /** @return HasMany<CustomerProviderTariff, $this> */
    public function tariffs(): HasMany
    {
        return $this->hasMany(CustomerProviderTariff::class);
    }

    /** @return HasMany<CustomerProviderProfitMargin, $this> */
    public function profitMargins(): HasMany
    {
        return $this->hasMany(CustomerProviderProfitMargin::class);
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

    /**
     * Patrón con el que se emitió `customer_code`. El global scope de NumberingPattern
     * deja fuera el patrón de otra company (la mitad ajena solo expone el código).
     *
     * @return BelongsTo<NumberingPattern, $this>
     */
    public function customerNumberingPattern(): BelongsTo
    {
        return $this->belongsTo(NumberingPattern::class, 'customer_numbering_pattern_id')->withTrashed();
    }

    /**
     * Patrón con el que se emitió `provider_code` (misma regla de perímetro).
     *
     * @return BelongsTo<NumberingPattern, $this>
     */
    public function providerNumberingPattern(): BelongsTo
    {
        return $this->belongsTo(NumberingPattern::class, 'provider_numbering_pattern_id')->withTrashed();
    }

    protected static function newFactory(): CustomerProviderFactory
    {
        return CustomerProviderFactory::new();
    }
}
