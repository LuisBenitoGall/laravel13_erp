<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\ProductPriceStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductPrice;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;

/**
 * Registra una nueva versión de precios: supersede current + create current.
 */
class RecordProductPrice
{
    public function handle(
        Product $product,
        string $referenceCost,
        string $baseSalePrice,
    ): ProductPrice {
        return DB::transaction(function () use ($product, $referenceCost, $baseSalePrice): ProductPrice {
            // Serializa supersede+create por producto (también sin current previa).
            Product::query()->whereKey($product->id)->lockForUpdate()->first();

            $product->prices()
                ->where('status', ProductPriceStatus::Current)
                ->update(['status' => ProductPriceStatus::Superseded->value]);

            return $product->prices()->create([
                'company_id' => $product->company_id,
                'reference_cost' => $this->normalizeDecimal($referenceCost, 4),
                'base_sale_price' => $this->normalizeDecimal($baseSalePrice, 3),
                'currency_id' => $this->resolveDefaultCurrencyId(),
                'status' => ProductPriceStatus::Current,
            ]);
        });
    }

    /**
     * Moneda default de la company de sesión (null si no hay).
     * No acepta currency_id del request (D1).
     */
    private function resolveDefaultCurrencyId(): ?int
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId === null) {
            return null;
        }

        $company = Company::query()->find($companyId);

        return $company?->defaultCurrency()?->id;
    }

    /**
     * Normaliza importe a string decimal sin float (R-BD-02).
     */
    private function normalizeDecimal(mixed $raw, int $scale): string
    {
        $asString = is_string($raw) ? trim($raw) : (string) $raw;
        $asString = str_replace(',', '.', $asString);

        return bcadd($asString, '0', $scale);
    }
}
