<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Actions\DeleteTariffProductExclusion;
use App\Domains\Catalog\Actions\UpsertTariffProductExclusion;
use App\Domains\Catalog\Http\Requests\StoreTariffProductExclusionRequest;
use App\Domains\Catalog\Http\Requests\UpdateTariffProductExclusionRequest;
use App\Domains\Catalog\Http\Resources\TariffProductExclusionResource;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use App\Domains\Catalog\Support\PremiumProductInertiaData;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TariffProductExclusionController extends Controller
{
    public function index(Tariff $tariff): JsonResponse
    {
        $this->authorize('viewAny', [TariffProductExclusion::class, $tariff]);

        $rows = $tariff->tariffProductExclusions()->with('product:id,name,ref')->orderBy('id')->get();

        return TariffProductExclusionResource::collection($rows)->response();
    }

    public function options(Request $request, Tariff $tariff): JsonResponse
    {
        $this->authorize('viewAny', [TariffProductExclusion::class, $tariff]);

        $search = $request->query('q');

        return response()->json([
            'data' => PremiumProductInertiaData::tariffOptions(
                $tariff,
                is_string($search) ? $search : null,
            ),
        ]);
    }

    public function store(
        StoreTariffProductExclusionRequest $request,
        Tariff $tariff,
        UpsertTariffProductExclusion $action,
    ): RedirectResponse {
        $action->handle(
            $tariff,
            (int) $request->validated('product_id'),
            (string) $request->validated('discount_rate'),
        );

        return back()->with('success', __('producto_premium_guardado'));
    }

    public function update(
        UpdateTariffProductExclusionRequest $request,
        Tariff $tariff,
        TariffProductExclusion $tariffProductExclusion,
        UpsertTariffProductExclusion $action,
    ): RedirectResponse {
        abort_unless((int) $tariffProductExclusion->tariff_id === (int) $tariff->id, 404);

        $action->handle(
            $tariff,
            (int) $tariffProductExclusion->product_id,
            (string) $request->validated('discount_rate'),
        );

        return back()->with('success', __('producto_premium_guardado'));
    }

    public function destroy(
        Tariff $tariff,
        TariffProductExclusion $tariffProductExclusion,
        DeleteTariffProductExclusion $action,
    ): RedirectResponse {
        abort_unless((int) $tariffProductExclusion->tariff_id === (int) $tariff->id, 404);
        $this->authorize('delete', $tariffProductExclusion);
        $action->handle($tariffProductExclusion);

        return back()->with('success', __('producto_premium_eliminado'));
    }
}
