<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use Illuminate\Database\Eloquent\Builder;

final class PremiumProductInertiaData
{
    /**
     * @return list<array{id: int, product_id: int, product_ref: string|null, product_name: string, discount_rate: string}>
     */
    public static function forTariff(Tariff $tariff): array
    {
        return $tariff->tariffProductExclusions()
            ->with('product:id,name,ref')
            ->orderBy('id')
            ->get()
            ->map(fn (TariffProductExclusion $row): array => [
                'id' => $row->id,
                'product_id' => $row->product_id,
                'product_ref' => $row->product?->ref,
                'product_name' => $row->product !== null ? (string) $row->product->name : '',
                'discount_rate' => (string) $row->discount_rate,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, product_id: int, product_ref: string|null, product_name: string, margin_rate: string}>
     */
    public static function forProfitMargin(ProfitMargin $profitMargin): array
    {
        return $profitMargin->profitMarginProductExclusions()
            ->with('product:id,name,ref')
            ->orderBy('id')
            ->get()
            ->map(fn (ProfitMarginProductExclusion $row): array => [
                'id' => $row->id,
                'product_id' => $row->product_id,
                'product_ref' => $row->product?->ref,
                'product_name' => $row->product !== null ? (string) $row->product->name : '',
                'margin_rate' => (string) $row->margin_rate,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, ref: string|null, name: string}>
     */
    public static function tariffOptions(Tariff $tariff, ?string $search = null): array
    {
        $taken = $tariff->tariffProductExclusions()->pluck('product_id')->all();

        return self::eligibleProducts($search, $taken);
    }

    /**
     * @return list<array{id: int, ref: string|null, name: string}>
     */
    public static function profitMarginOptions(ProfitMargin $profitMargin, ?string $search = null): array
    {
        $taken = $profitMargin->profitMarginProductExclusions()->pluck('product_id')->all();

        return self::eligibleProducts($search, $taken);
    }

    /**
     * @return array{
     *     premium_tariffs: list<array{id: int, name: string, status: string, master_rate: string, rate: string, is_premium: bool}>,
     *     premium_profit_margins: list<array{id: int, name: string, status: string, master_rate: string, rate: string, is_premium: bool}>
     * }
     */
    public static function forProduct(Product $product): array
    {
        $product->loadMissing(['currentPrice', 'tariffProductExclusions', 'profitMarginProductExclusions']);

        if ($product->currentPrice === null) {
            return [
                'premium_tariffs' => [],
                'premium_profit_margins' => [],
            ];
        }

        $tariffPremium = $product->tariffProductExclusions->keyBy('tariff_id');
        $marginPremium = $product->profitMarginProductExclusions->keyBy('profit_margin_id');

        $tariffs = Tariff::query()
            ->where(function (Builder $query) use ($tariffPremium): void {
                $query->where('status', TariffStatus::Active);
                if ($tariffPremium->isNotEmpty()) {
                    $query->orWhereIn('id', $tariffPremium->keys()->all());
                }
            })
            ->orderBy('name')
            ->get();

        $margins = ProfitMargin::query()
            ->where(function (Builder $query) use ($marginPremium): void {
                $query->where('status', ProfitMarginStatus::Active);
                if ($marginPremium->isNotEmpty()) {
                    $query->orWhereIn('id', $marginPremium->keys()->all());
                }
            })
            ->orderBy('name')
            ->get();

        return [
            'premium_tariffs' => $tariffs->map(function (Tariff $tariff) use ($tariffPremium): array {
                $row = $tariffPremium->get($tariff->id);
                $master = (string) $tariff->discount_rate;

                return [
                    'id' => $tariff->id,
                    'name' => $tariff->name,
                    'status' => $tariff->status->value,
                    'master_rate' => $master,
                    'rate' => $row !== null ? (string) $row->discount_rate : $master,
                    'is_premium' => $row !== null,
                ];
            })->values()->all(),
            'premium_profit_margins' => $margins->map(function (ProfitMargin $margin) use ($marginPremium): array {
                $row = $marginPremium->get($margin->id);
                $master = (string) $margin->margin_rate;

                return [
                    'id' => $margin->id,
                    'name' => $margin->name,
                    'status' => $margin->status->value,
                    'master_rate' => $master,
                    'rate' => $row !== null ? (string) $row->margin_rate : $master,
                    'is_premium' => $row !== null,
                ];
            })->values()->all(),
        ];
    }

    /**
     * @param  list<int>  $excludeIds
     * @return list<array{id: int, ref: string|null, name: string}>
     */
    private static function eligibleProducts(?string $search, array $excludeIds): array
    {
        $query = Product::query()
            ->where('status', ProductStatus::Active)
            ->whereHas('currentPrice')
            ->orderBy('name')
            ->limit(50);

        if ($excludeIds !== []) {
            $query->whereNotIn('id', $excludeIds);
        }

        if (is_string($search) && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('name', 'like', $term)
                    ->orWhere('ref', 'like', $term)
                    ->orWhere('manual_ref', 'like', $term);
            });
        }

        return $query->get(['id', 'name', 'ref'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'ref' => $product->ref,
                'name' => $product->name,
            ])
            ->values()
            ->all();
    }
}
