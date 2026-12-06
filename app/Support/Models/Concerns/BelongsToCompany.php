<?php

namespace App\Support\Models\Concerns;

use App\Support\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Global scope de tenant + fill de la columna ancla (R-TEN-02).
 *
 * Por defecto la columna es `company_id`. Un modelo puede override
 * `companyIdColumn()` (p. ej. CustomerProvider → `provider_id`).
 *
 * @mixin Model
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::creating(function (Model $model): void {
            /** @var self&Model $model */
            $column = $model->companyIdColumn();

            if ($model->getAttribute($column) !== null) {
                return;
            }

            $companyId = app(CurrentCompany::class)->id();

            if ($companyId !== null) {
                $model->setAttribute($column, $companyId);
            }
        });

        static::addGlobalScope('company', function (Builder $builder): void {
            $companyId = app(CurrentCompany::class)->id();

            if ($companyId !== null) {
                /** @var self&Model $scoped */
                $scoped = $builder->getModel();
                $builder->where(
                    $scoped->getTable().'.'.$scoped->companyIdColumn(),
                    $companyId,
                );
            }
        });
    }

    /**
     * Columna FK que ancla el tenant (sesión CurrentCompany).
     */
    protected function companyIdColumn(): string
    {
        return 'company_id';
    }

    public function belongsToCurrentCompany(): bool
    {
        $companyId = app(CurrentCompany::class)->id();

        return $companyId !== null
            && (int) $this->getAttribute($this->companyIdColumn()) === $companyId;
    }
}
