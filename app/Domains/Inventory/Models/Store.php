<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Town;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Enums\StoreType;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Almacén de la company en sesión.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $slug
 * @property StoreType $type
 * @property bool $featured
 * @property StoreStatus $status
 * @property string|null $address
 * @property string|null $cp
 * @property int|null $town_id
 * @property string|null $length_m
 * @property string|null $width_m
 * @property string|null $height_m
 * @property string|null $usable_volume
 * @property bool $usable_volume_manual
 * @property bool $has_map
 */
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'featured',
        'status',
        'address',
        'cp',
        'town_id',
        'length_m',
        'width_m',
        'height_m',
        'usable_volume',
        'usable_volume_manual',
        'has_map',
    ];

    protected function casts(): array
    {
        return [
            'type' => StoreType::class,
            'featured' => 'boolean',
            'status' => StoreStatus::class,
            'length_m' => 'decimal:3',
            'width_m' => 'decimal:3',
            'height_m' => 'decimal:3',
            'usable_volume' => 'decimal:3',
            'usable_volume_manual' => 'boolean',
            'has_map' => 'boolean',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Town, $this> */
    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class);
    }

    /** @return HasMany<StoreZone, $this> */
    public function zones(): HasMany
    {
        return $this->hasMany(StoreZone::class);
    }

    /** @return HasMany<StoreBin, $this> */
    public function bins(): HasMany
    {
        return $this->hasMany(StoreBin::class);
    }

    protected static function newFactory(): StoreFactory
    {
        return StoreFactory::new();
    }
}
