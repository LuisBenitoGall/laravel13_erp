<?php

namespace App\Domains\Admin\Models;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Support\Models\Concerns\Auditable;
use App\Support\Models\Concerns\BelongsToCompany;
use Database\Factories\WorksiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Obra / CC del cliente comercial (slice pricing Fase 2).
 *
 * @property int $id
 * @property int $customer_provider_id
 * @property int $provider_id
 * @property string $name
 * @property WorksiteStatus $status
 * @property list<float|int|string>|null $discount_rates
 * @property string|null $margin_rate
 */
class Worksite extends Model
{
    /** @use HasFactory<WorksiteFactory> */
    use Auditable, BelongsToCompany, HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_provider_id',
        'provider_id',
        'name',
        'status',
        'discount_rates',
        'margin_rate',
    ];

    protected function companyIdColumn(): string
    {
        return 'provider_id';
    }

    protected function casts(): array
    {
        return [
            'status' => WorksiteStatus::class,
            'discount_rates' => 'array',
            'margin_rate' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<CustomerProvider, $this> */
    public function customerProvider(): BelongsTo
    {
        return $this->belongsTo(CustomerProvider::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'provider_id');
    }

    protected static function newFactory(): WorksiteFactory
    {
        return WorksiteFactory::new();
    }
}
