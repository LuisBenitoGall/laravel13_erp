<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\Currency;
use App\Domains\Catalog\Enums\ProductPriceStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Support\Tenancy\CurrentCompany;

/**
 * Payload Inertia del tab Precios (Edit Product).
 */
final class ProductPriceInertiaData
{
    /**
     * @return array{
     *     current_price: array{id: int, reference_cost: string, base_sale_price: string, status: string, currency: array{id: int, code: string|null, symbol: string|null}|null, created_at: string|null, updated_at: string|null}|null,
     *     price_history: list<array{id: int, reference_cost: string, base_sale_price: string, status: string, currency: array{id: int, code: string|null, symbol: string|null}|null, created_at: string|null, updated_at: string|null}>,
     *     default_currency: array{id: int, code: string|null, symbol: string|null}|null
     * }
     */
    public static function for(Product $product): array
    {
        $history = $product->prices()
            ->with('currency:id,code,symbol')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ProductPrice $price): array => self::mapPrice($price))
            ->values()
            ->all();

        $current = collect($history)->first(
            fn (array $row): bool => $row['status'] === ProductPriceStatus::Current->value,
        );

        return [
            'current_price' => $current,
            'price_history' => $history,
            'default_currency' => self::defaultCurrencyPayload(),
        ];
    }

    /**
     * @return array{id: int, reference_cost: string, base_sale_price: string, status: string, currency: array{id: int, code: string|null, symbol: string|null}|null, created_at: string|null, updated_at: string|null}
     */
    private static function mapPrice(ProductPrice $price): array
    {
        return [
            'id' => $price->id,
            'reference_cost' => (string) $price->reference_cost,
            'base_sale_price' => (string) $price->base_sale_price,
            'status' => $price->status->value,
            'currency' => self::currencyPayload($price->currency),
            'created_at' => $price->created_at?->toIso8601String(),
            'updated_at' => $price->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{id: int, code: string|null, symbol: string|null}|null
     */
    private static function defaultCurrencyPayload(): ?array
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId === null) {
            return null;
        }

        $company = Company::query()->find($companyId);

        return self::currencyPayload($company?->defaultCurrency());
    }

    /**
     * @return array{id: int, code: string|null, symbol: string|null}|null
     */
    private static function currencyPayload(?Currency $currency): ?array
    {
        if ($currency === null) {
            return null;
        }

        return [
            'id' => $currency->id,
            'code' => $currency->code,
            'symbol' => $currency->symbol,
        ];
    }
}
