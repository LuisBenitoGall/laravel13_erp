<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Admin\Models\Company;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\ProfitMarginProductExclusionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Producto Premium de un margen: % propio margen×producto.
 *
 * @property int $id
 * @property int $company_id
 * @property int $profit_margin_id
 * @property int $product_id
 * @property string $margin_rate
 */
class ProfitMarginProductExclusion extends Model
{
    /** @use HasFactory<ProfitMarginProductExclusionFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'profit_margin_id',
        'product_id',
        'margin_rate',
    ];

    protected function casts(): array
    {
        return [
            'margin_rate' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<ProfitMargin, $this> */
    public function profitMargin(): BelongsTo
    {
        return $this->belongsTo(ProfitMargin::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function newFactory(): ProfitMarginProductExclusionFactory
    {
        return ProfitMarginProductExclusionFactory::new();
    }
}
