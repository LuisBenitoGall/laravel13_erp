<?php

namespace App\Domains\Admin\Models;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Models\User;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\WorksiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Centro de coste de la company en sesión (≠ Workplace). Sin tarifas en ficha:
 * cualquier CustomerProvider con `provider_id` = `company_id` puede referenciarla.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $slug
 * @property bool $billing_center
 * @property WorksiteStatus $status
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class Worksite extends Model
{
    /** @use HasFactory<WorksiteFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'slug',
        'billing_center',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'billing_center' => 'boolean',
            'status' => WorksiteStatus::class,
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return HasMany<WorksiteLocation, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(WorksiteLocation::class);
    }

    /** @return HasMany<WorksiteProviderTariff, $this> */
    public function providerTariffs(): HasMany
    {
        return $this->hasMany(WorksiteProviderTariff::class);
    }

    /** @return HasMany<WorksiteProviderProfitMargin, $this> */
    public function providerProfitMargins(): HasMany
    {
        return $this->hasMany(WorksiteProviderProfitMargin::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected static function newFactory(): WorksiteFactory
    {
        return WorksiteFactory::new();
    }
}
