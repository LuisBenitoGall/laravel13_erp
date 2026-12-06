<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Currency;
use App\Domains\Catalog\Enums\ProductPriceStatus;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\ProductPriceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Versión de precios de un Product (coste ref. + venta base).
 *
 * @property int $id
 * @property int $company_id
 * @property int $product_id
 * @property string $reference_cost
 * @property string $base_sale_price
 * @property int|null $currency_id
 * @property ProductPriceStatus $status
 */
class ProductPrice extends Model
{
    /** @use HasFactory<ProductPriceFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'company_id',
        'reference_cost',
        'base_sale_price',
        'currency_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'reference_cost' => 'decimal:4',
            'base_sale_price' => 'decimal:3',
            'currency_id' => 'integer',
            'status' => ProductPriceStatus::class,
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    protected static function newFactory(): ProductPriceFactory
    {
        return ProductPriceFactory::new();
    }
}
