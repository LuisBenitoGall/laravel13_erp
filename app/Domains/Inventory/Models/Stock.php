<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Enums\StockOperation;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea inmutable de kardex (R-BD-03: sin soft delete).
 *
 * @property int $id
 * @property int $company_id
 * @property int $product_id
 * @property int $lot_id
 * @property string|null $operation_group_id
 * @property int $store_id
 * @property int|null $store_bin_id
 * @property int $stock_movement_id
 * @property int $unit_id
 * @property string $qty
 * @property string $result
 * @property StockOperation $operation
 */
class Stock extends Model
{
    /** @use HasFactory<StockFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected $fillable = [
        'product_id',
        'lot_id',
        'operation_group_id',
        'store_id',
        'store_bin_id',
        'stock_movement_id',
        'unit_id',
        'qty',
        'result',
        'operation',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'result' => 'decimal:3',
            'operation' => StockOperation::class,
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

    /** @return BelongsTo<Lot, $this> */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<StoreBin, $this> */
    public function bin(): BelongsTo
    {
        return $this->belongsTo(StoreBin::class, 'store_bin_id');
    }

    /** @return BelongsTo<StockMovement, $this> */
    public function movement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'stock_movement_id');
    }

    /** @return BelongsTo<Unit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    protected static function newFactory(): StockFactory
    {
        return StockFactory::new();
    }
}
