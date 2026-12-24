<?php

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Actions\CreateStoreZone;
use App\Domains\Inventory\Actions\UpdateStoreZone;
use App\Domains\Inventory\Http\Requests\StoreStoreZoneRequest;
use App\Domains\Inventory\Http\Requests\StoreZoneTableRequest;
use App\Domains\Inventory\Http\Requests\UpdateStoreZoneRequest;
use App\Domains\Inventory\Http\Resources\StoreZoneResource;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreZone;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Zonas del mapa de un almacén; CRUD nested en el tab Zonas del Edit.
 * `{zone}` se resuelve con scoped binding sobre `Store::zones()`.
 */
class StoreZoneController extends Controller
{
    public function table(
        StoreZoneTableRequest $request,
        Store $store,
        TableBuilder $table,
    ): JsonResponse {
        $this->authorize('viewAny', [StoreZone::class, $store]);

        $query = $store->zones()
            ->withExists([
                'bins as has_bins' => fn ($bins) => $bins->withTrashed(),
            ])
            ->getQuery();

        if ($request->sorts() === []) {
            $query->orderBy('code');
        }

        return $table->for($query)
            ->searchable(['code', 'name'])
            ->request($request)
            ->through(StoreZoneResource::class)
            ->json();
    }

    public function store(
        StoreStoreZoneRequest $request,
        Store $store,
        CreateStoreZone $action,
    ): JsonResponse|RedirectResponse {
        $zone = $action->handle($store, $request->zonePayload());

        if ($request->wantsJson()) {
            return StoreZoneResource::make($zone)
                ->response()
                ->setStatusCode(201);
        }

        return back()->with('success', __('zona_creada'));
    }

    public function update(
        UpdateStoreZoneRequest $request,
        Store $store,
        StoreZone $zone,
        UpdateStoreZone $action,
    ): JsonResponse|RedirectResponse {
        $updated = $action->handle($store, $zone, $request->zonePayload());

        if ($request->wantsJson()) {
            return StoreZoneResource::make($updated)->response();
        }

        return back()->with('success', __('zona_actualizada'));
    }
}
