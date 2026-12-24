<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Admin\Models\Company;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\StoreBinFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Hueco del mapa interno; `code` es la ruta completa.
 *
 * @property int $id
 * @property int $company_id
 * @property int $store_id
 * @property int $store_zone_id
 * @property string $code
 * @property StoreBinStatus $status
 */
class StoreBin extends Model
{
    /** @use HasFactory<StoreBinFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'store_id',
        'store_zone_id',
        'code',
        'status',
    ];

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'status' => StoreBinStatus::class,
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<StoreZone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(StoreZone::class, 'store_zone_id');
    }

    protected static function newFactory(): StoreBinFactory
    {
        return StoreBinFactory::new();
    }
}
