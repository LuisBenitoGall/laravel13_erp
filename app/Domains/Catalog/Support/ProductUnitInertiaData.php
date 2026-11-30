<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use Throwable;

/**
 * Payload Inertia del tab Unidades (Edit Product).
 */
final class ProductUnitInertiaData
{
    /**
     * @return array{
     *     units: list<array{id: int, name: string, symbol: string|null, status: string, is_default: bool, is_base: bool, factor_to_base: string}>,
     *     unit_options: list<array{id: int, name: string, symbol: string|null, status: string}>,
     *     default_unit_id: int|null,
     *     base_unit_id: int|null,
     *     moq: string,
     *     sale_increment: string,
     *     resolved_sale_unit: array{id: int, name: string, symbol: string|null}|null,
     *     global_default_unit: array{id: int, name: string, symbol: string|null}|null
     * }
     */
    public static function for(Product $product): array
    {
        $product->loadMissing('units');

        return [
            'units' => self::mapUnits($product),
            'unit_options' => self::options(),
            'default_unit_id' => $product->preferredUnit()?->id,
            'base_unit_id' => $product->baseUnit()?->id,
            'moq' => (string) $product->moq,
            'sale_increment' => (string) $product->sale_increment,
            'resolved_sale_unit' => self::resolvedSaleUnit($product),
            'global_default_unit' => self::globalDefaultUnit(),
        ];
    }

    /**
     * @return list<array{id: int, name: string, symbol: string|null, status: string, is_default: bool, is_base: bool, factor_to_base: string}>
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
                'is_base' => (bool) data_get($unit->getRelations(), 'pivot.is_base', false),
                'factor_to_base' => (string) data_get($unit->getRelations(), 'pivot.factor_to_base', '1'),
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

    /**
     * @return array{id: int, name: string, symbol: string|null}|null
     */
    private static function resolvedSaleUnit(Product $product): ?array
    {
        try {
            $unit = ProductSaleUnit::resolve($product);
        } catch (Throwable) {
            return null;
        }

        return self::unitPayload($unit);
    }

    /**
     * Unit global `is_default` (fallback empty state; no preferida del producto).
     *
     * @return array{id: int, name: string, symbol: string|null}|null
     */
    private static function globalDefaultUnit(): ?array
    {
        $unit = Unit::query()->where('is_default', true)->first();

        return $unit !== null ? self::unitPayload($unit) : null;
    }

    /**
     * @return array{id: int, name: string, symbol: string|null}
     */
    private static function unitPayload(Unit $unit): array
    {
        return [
            'id' => $unit->id,
            'name' => $unit->name,
            'symbol' => $unit->symbol,
        ];
    }
}
