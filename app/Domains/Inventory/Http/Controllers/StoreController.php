<?php

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Country;
use App\Domains\Admin\Models\Province;
use App\Domains\Admin\Models\Town;
use App\Domains\Inventory\Actions\CreateStore;
use App\Domains\Inventory\Actions\DeleteStore;
use App\Domains\Inventory\Actions\EnableStoreMap;
use App\Domains\Inventory\Actions\MarkStoreFeatured;
use App\Domains\Inventory\Actions\UpdateStore;
use App\Domains\Inventory\Actions\UpdateStoreStatus;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Http\Requests\EnableStoreMapRequest;
use App\Domains\Inventory\Http\Requests\MarkStoreFeaturedRequest;
use App\Domains\Inventory\Http\Requests\StoreStoreRequest;
use App\Domains\Inventory\Http\Requests\StoreTableRequest;
use App\Domains\Inventory\Http\Requests\UpdateStoreRequest;
use App\Domains\Inventory\Http\Requests\UpdateStoreStatusRequest;
use App\Domains\Inventory\Http\Resources\StoreResource;
use App\Domains\Inventory\Models\Store;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class StoreController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Store::class);

        return Inertia::render('Inventory/Stores/Index', [
            'can' => [
                'create' => $request->user()?->can('stores.create') ?? false,
                'update' => $request->user()?->can('stores.update') ?? false,
                'delete' => $request->user()?->can('stores.delete') ?? false,
            ],
        ]);
    }

    public function table(StoreTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', Store::class);

        $query = Store::query()->with(['town.province.country']);

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, StoreStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name', 'slug', 'address', 'cp'])
            ->request($request)
            ->through(StoreResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Store::class);

        return Inertia::render('Inventory/Stores/Create', [
            'countries' => $this->activeCountries(),
        ]);
    }

    public function store(StoreStoreRequest $request, CreateStore $action): RedirectResponse
    {
        $store = $action->handle($request->validated());

        return to_route('stocks.stores.edit', $store)
            ->with('success', __('almacen_creado'));
    }

    public function edit(Store $store): InertiaResponse
    {
        $this->authorize('update', $store);

        $store->load(['town.province.country']);

        return Inertia::render('Inventory/Stores/Edit', [
            'store' => StoreResource::make($store)->resolve(),
            'countries' => $this->activeCountries(),
        ]);
    }

    public function update(
        UpdateStoreRequest $request,
        Store $store,
        UpdateStore $action,
    ): RedirectResponse {
        $action->handle($store, $request->validated());

        return back()->with('success', __('almacen_actualizado'));
    }

    public function updateStatus(
        UpdateStoreStatusRequest $request,
        Store $store,
        UpdateStoreStatus $action,
    ): JsonResponse {
        $status = StoreStatus::from($request->validated('status'));
        $updated = $action->handle($store, $status);

        return response()->json([
            'status' => $updated->status->value,
            'featured' => (bool) $updated->featured,
        ]);
    }

    public function enableMap(
        EnableStoreMapRequest $request,
        Store $store,
        EnableStoreMap $action,
    ): JsonResponse|RedirectResponse {
        $updated = $action->handle($store);

        if ($request->wantsJson()) {
            return response()->json([
                'has_map' => (bool) $updated->has_map,
            ]);
        }

        return back()->with('success', __('mapa_encendido'));
    }

    public function markFeatured(
        MarkStoreFeaturedRequest $request,
        Store $store,
        MarkStoreFeatured $action,
    ): JsonResponse {
        $updated = $action->handle($store, (bool) $request->validated('featured'));

        return response()->json([
            'featured' => (bool) $updated->featured,
        ]);
    }

    public function destroy(Request $request, Store $store, DeleteStore $action): RedirectResponse|Response
    {
        $this->authorize('delete', $store);
        $action->handle($store);

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return to_route('stocks.stores.index')
            ->with('success', __('almacen_eliminado'));
    }

    /** Cascada geografía: stores.create o stores.update (sin exigir countries.view). */
    public function countryOptions(): JsonResponse
    {
        $this->authorizeGeographyCascade();

        return response()->json($this->activeCountries());
    }

    public function provinceOptions(Country $country): JsonResponse
    {
        $this->authorizeGeographyCascade();

        return response()->json(
            Province::query()
                ->where('country_id', $country->id)
                ->where('status', GeographyStatus::Active->value)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Province $province): array => [
                    'id' => $province->id,
                    'name' => $province->name,
                ])
                ->values()
                ->all(),
        );
    }

    public function townOptions(Province $province): JsonResponse
    {
        $this->authorizeGeographyCascade();

        return response()->json(
            Town::query()
                ->where('province_id', $province->id)
                ->where('status', GeographyStatus::Active->value)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Town $town): array => [
                    'id' => $town->id,
                    'name' => $town->name,
                ])
                ->values()
                ->all(),
        );
    }

    private function authorizeGeographyCascade(): void
    {
        $user = request()->user();
        abort_unless(
            $user !== null && (
                $user->can('create', Store::class)
                || $user->can('stores.update')
            ),
            403,
        );
    }

    /** @return list<array{id: int, name: string}> */
    private function activeCountries(): array
    {
        return Country::query()
            ->where('status', GeographyStatus::Active->value)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Country $country): array => [
                'id' => $country->id,
                'name' => $country->name,
            ])
            ->values()
            ->all();
    }
}
