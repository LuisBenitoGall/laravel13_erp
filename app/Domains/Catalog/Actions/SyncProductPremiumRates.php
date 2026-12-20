<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\Tariff;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncProductPremiumRates
{
    public function __construct(
        private readonly UpsertTariffProductExclusion $upsertTariff,
        private readonly UpsertProfitMarginProductExclusion $upsertMargin,
    ) {}

    /**
     * @param  list<array{tariff_id: int, discount_rate: string}>  $tariffs
     * @param  list<array{profit_margin_id: int, margin_rate: string}>  $profitMargins
     */
    public function handle(Product $product, array $tariffs, array $profitMargins): void
    {
        DB::transaction(function () use ($product, $tariffs, $profitMargins): void {
            $product->loadMissing('currentPrice');

            if ($product->currentPrice === null) {
                throw ValidationException::withMessages([
                    'product_id' => __('producto_premium_sin_pvp'),
                ]);
            }

            foreach ($tariffs as $row) {
                $tariff = Tariff::query()->find($row['tariff_id']);

                if ($tariff === null) {
                    throw ValidationException::withMessages([
                        'tariffs' => __('tarifa_fuera_de_empresa'),
                    ]);
                }

                $this->upsertTariff->handle($tariff, $product->id, (string) $row['discount_rate']);
            }

            foreach ($profitMargins as $row) {
                $margin = ProfitMargin::query()->find($row['profit_margin_id']);

                if ($margin === null) {
                    throw ValidationException::withMessages([
                        'profit_margins' => __('margen_fuera_de_empresa'),
                    ]);
                }

                $this->upsertMargin->handle($margin, $product->id, (string) $row['margin_rate']);
            }
        });
    }
}
