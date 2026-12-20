<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Admin\Models\Company;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\TariffProductExclusionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Producto Premium de una tarifa: % propio tarifa×producto (v1 tariff_products_excluded).
 *
 * @property int $id
 * @property int $company_id
 * @property int $tariff_id
 * @property int $product_id
 * @property string $discount_rate
 */
class TariffProductExclusion extends Model
{
    /** @use HasFactory<TariffProductExclusionFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'tariff_id',
        'product_id',
        'discount_rate',
    ];

    protected function casts(): array
    {
        return [
            'discount_rate' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Tariff, $this> */
    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function newFactory(): TariffProductExclusionFactory
    {
        return TariffProductExclusionFactory::new();
    }
}
