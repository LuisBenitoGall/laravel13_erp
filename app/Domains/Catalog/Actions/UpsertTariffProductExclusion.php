<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpsertTariffProductExclusion
{
    public function handle(Tariff $tariff, int $productId, string $rate): ?TariffProductExclusion
    {
        return DB::transaction(function () use ($tariff, $productId, $rate): ?TariffProductExclusion {
            $companyId = app(CurrentCompany::class)->id();

            if ($companyId === null || (int) $tariff->company_id !== (int) $companyId) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_fuera_de_empresa'),
                ]);
            }

            $normalized = bcadd($rate, '0', 4);

            if (bccomp($normalized, '0', 4) < 0 || bccomp($normalized, '100', 4) > 0) {
                throw ValidationException::withMessages([
                    'discount_rate' => __('porcentaje_premium_rango'),
                ]);
            }

            $product = Product::query()->with('currentPrice')->find($productId);

            if ($product === null || (int) $product->company_id !== (int) $companyId) {
                throw ValidationException::withMessages([
                    'product_id' => __('producto_fuera_de_empresa'),
                ]);
            }

            $existing = TariffProductExclusion::withTrashed()
                ->where('tariff_id', $tariff->id)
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

            if (bccomp($normalized, (string) $tariff->discount_rate, 4) === 0) {
                if ($isLive) {
                    $existing->delete();
                }

                return null;
            }

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->update(['discount_rate' => $normalized]);

                return $existing->fresh();
            }

            return TariffProductExclusion::query()->create([
                'tariff_id' => $tariff->id,
                'product_id' => $product->id,
                'discount_rate' => $normalized,
            ]);
        });
    }
}
