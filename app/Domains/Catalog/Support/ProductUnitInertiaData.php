<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;

/**
 * Payload Inertia del tab Unidades (Edit Product).
 */
final class ProductUnitInertiaData
{
    /**
     * @return array{
     *     units: list<array{id: int, name: string, symbol: string|null, status: string, is_default: bool}>,
     *     unit_options: list<array{id: int, name: string, symbol: string|null, status: string}>,
     *     default_unit_id: int|null
     * }
     */
    public static function for(Product $product): array
    {
        $product->loadMissing('units');

        return [
            'units' => self::mapUnits($product),
            'unit_options' => self::options(),
            'default_unit_id' => $product->preferredUnit()?->id,
        ];
    }

    /**
     * @return list<array{id: int, name: string, symbol: string|null, status: string, is_default: bool}>
     */
    public static function mapUnits(Product $product): array
    {
        return $product->units
            ->map(fn (Unit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->name,
                'symbol' => $unit->symbol,
                'status' => $unit->status->value,
                'is_default' => (bool) data_get($unit->getRelations(), 'pivot.is_default', false),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, symbol: string|null, status: string}>
     */
    public static function options(): array
    {
        return Unit::query()
            ->where('status', UnitStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name', 'symbol', 'status'])
            ->map(fn (Unit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->name,
                'symbol' => $unit->symbol,
                'status' => $unit->status->value,
            ])
            ->values()
            ->all();
    }
}
