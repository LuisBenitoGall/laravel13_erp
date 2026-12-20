<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Actions\SyncProductPremiumRates;
use App\Domains\Catalog\Http\Requests\UpdateProductPremiumRatesRequest;
use App\Domains\Catalog\Models\Product;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class ProductPremiumRateController extends Controller
{
    public function update(
        UpdateProductPremiumRatesRequest $request,
        Product $product,
        SyncProductPremiumRates $action,
    ): RedirectResponse {
        /** @var list<array{tariff_id: int, discount_rate: string}> $tariffs */
        $tariffs = $request->validated('tariffs');
        /** @var list<array{profit_margin_id: int, margin_rate: string}> $profitMargins */
        $profitMargins = $request->validated('profit_margins');

        $action->handle($product, $tariffs, $profitMargins);

        return back()->with('success', __('productos_premium_actualizados'));
    }
}
