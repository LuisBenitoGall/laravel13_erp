<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpsertProfitMarginProductExclusion
{
    public function handle(ProfitMargin $profitMargin, int $productId, string $rate): ?ProfitMarginProductExclusion
    {
        return DB::transaction(function () use ($profitMargin, $productId, $rate): ?ProfitMarginProductExclusion {
            $companyId = app(CurrentCompany::class)->id();

            if ($companyId === null || (int) $profitMargin->company_id !== (int) $companyId) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_fuera_de_empresa'),
                ]);
            }

            $normalized = bcadd($rate, '0', 4);

            if (bccomp($normalized, '0', 4) < 0 || bccomp($normalized, '100', 4) > 0) {
                throw ValidationException::withMessages([
                    'margin_rate' => __('porcentaje_premium_rango'),
                ]);
            }

            $product = Product::query()->with('currentPrice')->find($productId);

            if ($product === null || (int) $product->company_id !== (int) $companyId) {
                throw ValidationException::withMessages([
                    'product_id' => __('producto_fuera_de_empresa'),
                ]);
            }

            $existing = ProfitMarginProductExclusion::withTrashed()
                ->where('profit_margin_id', $profitMargin->id)
                ->where('product_id', $product->id)
                ->orderByDesc('id')
                ->first();

            $isLive = $existing !== null && $existing->deleted_at === null;

            if (! $isLive) {
                if ($product->status !== ProductStatus::Active) {
                    throw ValidationException::withMessages([
                        'product_id' => __('producto_premium_inactivo'),
                    ]);
                }

                if ($product->currentPrice === null) {
                    throw ValidationException::withMessages([
                        'product_id' => __('producto_premium_sin_pvp'),
                    ]);
                }
            }

            if (bccomp($normalized, (string) $profitMargin->margin_rate, 4) === 0) {
                if ($isLive) {
                    $existing->delete();
                }

                return null;
            }

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->update(['margin_rate' => $normalized]);

                return $existing->fresh();
            }

            return ProfitMarginProductExclusion::query()->create([
                'profit_margin_id' => $profitMargin->id,
                'product_id' => $product->id,
                'margin_rate' => $normalized,
            ]);
        });
    }
}
