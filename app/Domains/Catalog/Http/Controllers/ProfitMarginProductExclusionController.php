<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Actions\DeleteProfitMarginProductExclusion;
use App\Domains\Catalog\Actions\UpsertProfitMarginProductExclusion;
use App\Domains\Catalog\Http\Requests\StoreProfitMarginProductExclusionRequest;
use App\Domains\Catalog\Http\Requests\UpdateProfitMarginProductExclusionRequest;
use App\Domains\Catalog\Http\Resources\ProfitMarginProductExclusionResource;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use App\Domains\Catalog\Support\PremiumProductInertiaData;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfitMarginProductExclusionController extends Controller
{
    public function index(ProfitMargin $profitMargin): JsonResponse
    {
        $this->authorize('viewAny', [ProfitMarginProductExclusion::class, $profitMargin]);

        $rows = $profitMargin->profitMarginProductExclusions()->with('product:id,name,ref')->orderBy('id')->get();

        return ProfitMarginProductExclusionResource::collection($rows)->response();
    }

    public function options(Request $request, ProfitMargin $profitMargin): JsonResponse
    {
        $this->authorize('viewAny', [ProfitMarginProductExclusion::class, $profitMargin]);

        $search = $request->query('q');

        return response()->json([
            'data' => PremiumProductInertiaData::profitMarginOptions(
                $profitMargin,
                is_string($search) ? $search : null,
            ),
        ]);
    }

    public function store(
        StoreProfitMarginProductExclusionRequest $request,
        ProfitMargin $profitMargin,
        UpsertProfitMarginProductExclusion $action,
    ): RedirectResponse {
        $action->handle(
            $profitMargin,
            (int) $request->validated('product_id'),
            (string) $request->validated('margin_rate'),
        );

        return back()->with('success', __('producto_premium_guardado'));
    }

    public function update(
        UpdateProfitMarginProductExclusionRequest $request,
        ProfitMargin $profitMargin,
        ProfitMarginProductExclusion $profitMarginProductExclusion,
        UpsertProfitMarginProductExclusion $action,
    ): RedirectResponse {
        abort_unless((int) $profitMarginProductExclusion->profit_margin_id === (int) $profitMargin->id, 404);

        $action->handle(
            $profitMargin,
            (int) $profitMarginProductExclusion->product_id,
            (string) $request->validated('margin_rate'),
        );

        return back()->with('success', __('producto_premium_guardado'));
    }

    public function destroy(
        ProfitMargin $profitMargin,
        ProfitMarginProductExclusion $profitMarginProductExclusion,
        DeleteProfitMarginProductExclusion $action,
    ): RedirectResponse {
        abort_unless((int) $profitMarginProductExclusion->profit_margin_id === (int) $profitMargin->id, 404);
        $this->authorize('delete', $profitMarginProductExclusion);
        $action->handle($profitMarginProductExclusion);

        return back()->with('success', __('producto_premium_eliminado'));
    }
}
