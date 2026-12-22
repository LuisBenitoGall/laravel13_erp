<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Enums\ProductPriceStatus;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Enums\ProductType;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Producto del catálogo de la company en sesión (físico o servicio).
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property ProductType $type
 * @property ProductStatus $status
 * @property string|null $ref
 * @property string|null $manual_ref
 * @property int|null $numbering_pattern_id
 * @property int|null $family_id
 * @property string $moq
 * @property string $sale_increment
 * @property bool $stock_management
 * @property bool $batch_management
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    /** `ref` / `numbering_pattern_id` fuera de fillable: solo los asigna UpdateProduct vía numeración. */
    protected $fillable = [
        'name',
        'type',
        'status',
        'manual_ref',
        'family_id',
        'moq',
        'sale_increment',
        'stock_management',
        'batch_management',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => ProductStatus::class,
            'family_id' => 'integer',
            'numbering_pattern_id' => 'integer',
            'moq' => 'decimal:2',
            'sale_increment' => 'decimal:2',
            'stock_management' => 'boolean',
            'batch_management' => 'boolean',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Family, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /** @return BelongsTo<NumberingPattern, $this> */
    public function numberingPattern(): BelongsTo
    {
        return $this->belongsTo(NumberingPattern::class)->withTrashed();
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withTimestamps();
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /** @return HasMany<ProductDoc, $this> */
    public function docs(): HasMany
    {
        return $this->hasMany(ProductDoc::class);
    }

    /** @return HasMany<ProductPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /** @return HasOne<ProductPrice, $this> */
    public function currentPrice(): HasOne
    {
        return $this->hasOne(ProductPrice::class)
            ->where('status', ProductPriceStatus::Current);
    }

    /** @return HasMany<TariffProductExclusion, $this> */
    public function tariffProductExclusions(): HasMany
    {
        return $this->hasMany(TariffProductExclusion::class);
    }

    /** @return HasMany<ProfitMarginProductExclusion, $this> */
    public function profitMarginProductExclusions(): HasMany
    {
        return $this->hasMany(ProfitMarginProductExclusion::class);
    }

    /** @return BelongsToMany<Unit, $this> */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'product_unit')
            ->withPivot(['is_default', 'is_base', 'factor_to_base'])
            ->withTimestamps();
    }

    public function preferredUnit(): ?Unit
    {
        if ($this->relationLoaded('units')) {
            /** @var Unit|null $unit */
            $unit = $this->units->first(
                fn (Unit $item): bool => (bool) data_get($item->getRelations(), 'pivot.is_default', false),
            );

            return $unit;
        }

        return $this->units()
            ->wherePivot('is_default', true)
            ->first();
    }

    public function baseUnit(): ?Unit
    {
        if ($this->relationLoaded('units')) {
            /** @var Unit|null $unit */
            $unit = $this->units->first(
                fn (Unit $item): bool => (bool) data_get($item->getRelations(), 'pivot.is_base', false),
            );

            return $unit;
        }

        return $this->units()
            ->wherePivot('is_base', true)
            ->first();
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }
}
