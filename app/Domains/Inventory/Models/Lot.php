<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Models\Product;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\LotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Maestro de lote por producto y company (sin saldo propio; los nombrados pueden nacer vacíos).
 *
 * @property int $id
 * @property int $company_id
 * @property int $product_id
 * @property string $code
 */
class Lot extends Model
{
    /** Código de arranque reservado: solo lo crea el sistema. */
    public const STARTUP_CODE = '1';

    /** @use HasFactory<LotFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'code',
    ];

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

    /** @return HasMany<Stock, $this> */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    protected static function newFactory(): LotFactory
    {
        return LotFactory::new();
    }
}
