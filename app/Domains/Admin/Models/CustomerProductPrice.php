<?php

namespace App\Domains\Admin\Models;

use App\Domains\Catalog\Models\Product;
use App\Support\Models\Concerns\Auditable;
use App\Support\Tenancy\CurrentCompany;
use Database\Factories\CustomerProductPriceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Precio pactado producto × cliente comercial × obra opcional (Fase 3).
 *
 * Sin BelongsToCompany / sin `provider_id` propio (excepción R-TEN-02 del
 * change): aislamiento vía scope `currentProvider` →
 * `customer_providers.provider_id`.
 *
 * @property int $id
 * @property int $customer_provider_id
 * @property int $product_id
 * @property int|null $worksite_id
 * @property string $price
 */
class CustomerProductPrice extends Model
{
    /** @use HasFactory<CustomerProductPriceFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_provider_id',
        'product_id',
        'worksite_id',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:3',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('current_provider', function (Builder $builder): void {
            static::applyCurrentProviderConstraint($builder);
        });
    }

    /**
     * API nombrada (design/tasks): misma lógica que el global scope
     * `current_provider`. Útil tras `withoutGlobalScope('current_provider')`.
     *
     * @param  Builder<static>  $query
     */
    public function scopeForCurrentProvider(Builder $query): void
    {
        static::applyCurrentProviderConstraint($query);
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

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Worksite, $this> */
    public function worksite(): BelongsTo
    {
        return $this->belongsTo(Worksite::class);
    }

    protected static function newFactory(): CustomerProductPriceFactory
    {
        return CustomerProductPriceFactory::new();
    }
}
