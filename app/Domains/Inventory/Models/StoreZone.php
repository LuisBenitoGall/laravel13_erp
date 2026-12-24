<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Admin\Models\Company;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\StoreZoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Zona del mapa interno de un almacén.
 *
 * @property int $id
 * @property int $company_id
 * @property int $store_id
 * @property string $code
 * @property string $name
 * @property array{separator: string, segments: list<string>} $template
 */
class StoreZone extends Model
{
    /** @use HasFactory<StoreZoneFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'store_id',
        'code',
        'name',
        'template',
    ];

    protected function casts(): array
    {
        return [
            'template' => 'array',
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

    /** @return HasMany<StoreBin, $this> */
    public function bins(): HasMany
    {
        return $this->hasMany(StoreBin::class);
    }

    protected static function newFactory(): StoreZoneFactory
    {
        return StoreZoneFactory::new();
    }
}
