<?php

namespace App\Domains\Admin\Models;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Support\Models\Concerns\Auditable;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Catálogo global de tipos de movimiento de stock (excepción R-TEN-01 --global; sin company_id).
 *
 * @property int $id
 * @property string $acronym
 * @property string $name
 * @property StockMovementSign $sign
 * @property StockMovementStatus $status
 */
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /** @var list<string> */
    public const SEEDED_ACRONYMS = ['EM', 'SM', 'TA', 'DI'];

    protected $fillable = [
        'acronym',
        'name',
        'sign',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sign' => StockMovementSign::class,
            'status' => StockMovementStatus::class,
        ];
    }

    public function isSeeded(): bool
    {
        return in_array($this->acronym, self::SEEDED_ACRONYMS, true);
    }

    protected static function newFactory(): StockMovementFactory
    {
        return StockMovementFactory::new();
    }
}
