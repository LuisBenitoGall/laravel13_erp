<?php

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Actions\CreateStoreBin;
use App\Domains\Inventory\Actions\ExpandStoreBins;
use App\Domains\Inventory\Actions\GenerateStoreBins;
use App\Domains\Inventory\Actions\UpdateStoreBinStatus;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Http\Requests\ExpandStoreBinsRequest;
use App\Domains\Inventory\Http\Requests\GenerateStoreBinsRequest;
use App\Domains\Inventory\Http\Requests\PreviewStoreBinsExpandRequest;
use App\Domains\Inventory\Http\Requests\PreviewStoreBinsRequest;
use App\Domains\Inventory\Http\Requests\StoreBinTableRequest;
use App\Domains\Inventory\Http\Requests\StoreStoreBinRequest;
use App\Domains\Inventory\Http\Requests\UpdateStoreBinStatusRequest;
use App\Domains\Inventory\Http\Resources\StoreBinResource;
use App\Domains\Inventory\Http\Resources\StoreResource;
use App\Domains\Inventory\Http\Resources\StoreZoneResource;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StockBalance;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Huecos de una zona; listado nested desde la fila de zona.
 * `{zone}` y `{bin}` se resuelven con scoped bindings.
 */
class StoreBinController extends Controller
{
    public function index(Store $store, StoreZone $zone): InertiaResponse
    {
        $this->authorize('viewAny', [StoreBin::class, $zone]);

        $store->load(['town.province.country']);

        return Inertia::render('Inventory/Stores/Bins/Index', [
            'store' => StoreResource::make($store)->resolve(),
            'zone' => StoreZoneResource::make($zone)->resolve(),
        ]);
    }

    public function table(
        StoreBinTableRequest $request,
        Store $store,
        StoreZone $zone,
        TableBuilder $table,
        StockBalance $balance,
    ): JsonResponse {
        $this->authorize('viewAny', [StoreBin::class, $zone]);

        $query = $balance->zoneBinsWithQuantityQuery($zone->bins()->getQuery());

        if ($request->sorts() === []) {
            $query->orderBy('code');
        }

        return $table->for($query)
            ->searchable(['code'])
            ->filterUsing('quantity', function (Builder $query, string $type, mixed $value): void {
                $query->whereRaw('(quantity + 0) = (? + 0)', [StockBalance::format($value)]);
            })
            ->request($request)
            ->through(StoreBinResource::class)
            ->json();
    }

    public function store(
        StoreStoreBinRequest $request,
        Store $store,
        StoreZone $zone,
        CreateStoreBin $action,
    ): JsonResponse|RedirectResponse {
        $bin = $action->handle($zone, $request->binPayload());

        if ($request->wantsJson()) {
            return StoreBinResource::make($bin)
                ->response()
                ->setStatusCode(201);
        }

        return back()->with('success', __('hueco_creado'));
    }

    public function previewGenerate(
        PreviewStoreBinsRequest $request,
        Store $store,
        StoreZone $zone,
        GenerateStoreBins $action,
    ): JsonResponse {
        return response()->json($action->preview($zone, $request->generatePayload()));
    }

    public function generate(
        GenerateStoreBinsRequest $request,
        Store $store,
        StoreZone $zone,
        GenerateStoreBins $action,
    ): JsonResponse {
        $created = $action->handle($zone, $request->generatePayload());

        return response()->json([
            'created' => $created,
        ], 201);
    }

    public function previewExpand(
        PreviewStoreBinsExpandRequest $request,
        Store $store,
        StoreZone $zone,
        ExpandStoreBins $action,
    ): JsonResponse {
        return response()->json($action->preview($zone, $request->expandPayload()));
    }

    public function expand(
        ExpandStoreBinsRequest $request,
        Store $store,
        StoreZone $zone,
        ExpandStoreBins $action,
    ): JsonResponse {
        $result = $action->handle($zone, $request->expandPayload());

        return response()->json($result, 201);
    }

    public function updateStatus(
        UpdateStoreBinStatusRequest $request,
        Store $store,
        StoreZone $zone,
        StoreBin $bin,
        UpdateStoreBinStatus $action,
    ): JsonResponse {
        $status = StoreBinStatus::from($request->validated('status'));
        $updated = $action->handle($bin, $status);

        return response()->json([
            'status' => $updated->status->value,
        ]);
    }
}
