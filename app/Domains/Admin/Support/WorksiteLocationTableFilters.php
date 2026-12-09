<?php

namespace App\Domains\Admin\Support;

use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Filtros ServerTable de locations: address/cp son columnas; geo vía whereHas.
 */
final class WorksiteLocationTableFilters
{
    public static function apply(TableBuilder $table): TableBuilder
    {
        return $table
            ->filterUsing('town_name', self::likeHas('town'))
            ->filterUsing('province_name', self::likeHas('town.province'))
            ->filterUsing('country_name', self::likeHas('town.province.country'));
    }

    /**
     * @return callable(Builder<covariant Model>, string, mixed): void
     */
    private static function likeHas(string $relation): callable
    {
        return function (Builder $builder, string $type, mixed $value) use ($relation): void {
            $term = trim((string) $value);

            if ($term === '') {
                return;
            }

            match ($type) {
                'like', '=', 'eq' => $builder->whereHas(
                    $relation,
                    fn (Builder $q) => $q->where('name', 'like', "%{$term}%"),
                ),
                default => null,
            };
        };
    }
}
