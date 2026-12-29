<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Models\Product;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\StockTotalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consolidado de existencias producto × almacén (sin soft delete; D6).
 *
 * @property int $id
 * @property int $company_id
 * @property int $product_id
 * @property int $store_id
 * @property string $total
 */
class StockTotal extends Model
{
    /** @use HasFactory<StockTotalFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected $fillable = [
        'product_id',
        'store_id',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:3',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    protected static function newFactory(): StockTotalFactory
    {
        return StockTotalFactory::new();
    }
}
