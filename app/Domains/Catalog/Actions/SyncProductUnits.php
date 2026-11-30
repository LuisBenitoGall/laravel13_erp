<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Sincroniza Units adoptadas: set + ≤1 preferida + ≤1 base + factores a base + MOQ/incremento.
 */
class SyncProductUnits
{
    /**
     * @param  list<int|string>  $unitIds
     * @param  array<string|int, string|int|float>  $factors
     */
    public function handle(
        Product $product,
        array $unitIds,
        ?int $defaultUnitId,
        ?int $baseUnitId,
        array $factors = [],
        string $moq = '1.00',
        string $saleIncrement = '1.00',
    ): Product {
        return DB::transaction(function () use ($product, $unitIds, $defaultUnitId, $baseUnitId, $factors, $moq, $saleIncrement): Product {
            $ids = array_values(array_unique(array_map('intval', $unitIds)));

            if ($ids === []) {
                $product->units()->detach();
            } else {
                $normalizedFactors = [];
                foreach ($factors as $key => $value) {
                    $normalizedFactors[(string) $key] = $value;
                }

                $sync = [];
                foreach ($ids as $id) {
                    $isBase = $baseUnitId !== null && $id === $baseUnitId;
                    $factorKey = (string) $id;
                    $rawFactor = array_key_exists($factorKey, $normalizedFactors)
                        ? $normalizedFactors[$factorKey]
                        : null;
                    $factor = $isBase
                        ? '1.000000'
                        : $this->normalizeFactorToBase($rawFactor);

                    $sync[$id] = [
                        'is_default' => $defaultUnitId !== null && $id === $defaultUnitId,
                        'is_base' => $isBase,
                        'factor_to_base' => $factor,
                    ];
                }

                $product->units()->sync($sync);
            }

            $product->forceFill([
                'moq' => $this->normalizeQuantity($moq),
                'sale_increment' => $this->normalizeQuantity($saleIncrement),
            ])->save();

            return $product->refresh();
        });
    }

    /**
     * Normaliza el coeficiente a string decimal(20,6) sin float (R-BD-02).
     */
    private function normalizeFactorToBase(mixed $raw): string
    {
        $asString = is_string($raw) ? trim($raw) : (string) $raw;
        $asString = str_replace(',', '.', $asString);

        return bcadd($asString, '0', 6);
    }

    /**
     * Normaliza cantidad a string decimal(20,2) sin float (R-BD-02).
     */
    private function normalizeQuantity(mixed $raw): string
    {
        $asString = is_string($raw) ? trim($raw) : (string) $raw;
        $asString = str_replace(',', '.', $asString);

        return bcadd($asString, '0', 2);
    }
}
