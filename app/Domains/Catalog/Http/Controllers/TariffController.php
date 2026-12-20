<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Actions\CreateTariff;
use App\Domains\Catalog\Actions\DeleteTariff;
use App\Domains\Catalog\Actions\UpdateTariff;
use App\Domains\Catalog\Actions\UpdateTariffStatus;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Http\Requests\StoreTariffRequest;
use App\Domains\Catalog\Http\Requests\TariffTableRequest;
use App\Domains\Catalog\Http\Requests\UpdateTariffRequest;
use App\Domains\Catalog\Http\Requests\UpdateTariffStatusRequest;
use App\Domains\Catalog\Http\Resources\TariffResource;
use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Support\PremiumProductInertiaData;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TariffController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', Tariff::class);

        return Inertia::render('Catalog/Tariffs/Index');
    }

    public function table(TariffTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', Tariff::class);

        $query = Tariff::query();

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, TariffStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name', 'slug', 'description'])
            ->request($request)
            ->through(TariffResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Tariff::class);

        return Inertia::render('Catalog/Tariffs/Create');
    }

    public function store(StoreTariffRequest $request, CreateTariff $action): RedirectResponse
    {
        $tariff = $action->handle($request->validated());

        return to_route('products.tariffs.edit', $tariff)
            ->with('success', __('tarifa_creada'));
    }

    public function edit(Tariff $tariff): InertiaResponse
    {
        $this->authorize('update', $tariff);

        return Inertia::render('Catalog/Tariffs/Edit', [
            'tariff' => TariffResource::make($tariff)->resolve(),
            'premium_products' => PremiumProductInertiaData::forTariff($tariff),
            'can' => [
                'update' => request()->user()?->can('update', $tariff) ?? false,
            ],
        ]);
    }

    public function update(
        UpdateTariffRequest $request,
        Tariff $tariff,
        UpdateTariff $action,
    ): RedirectResponse {
        $action->handle($tariff, $request->validated());

        return back()->with('success', __('tarifa_actualizada'));
    }

    public function updateStatus(
        UpdateTariffStatusRequest $request,
        Tariff $tariff,
        UpdateTariffStatus $action,
    ): JsonResponse {
        $status = TariffStatus::from($request->validated('status'));
        $updated = $action->handle($tariff, $status);

        return response()->json([
            'status' => $updated->status->value,
        ]);
    }

    public function destroy(Tariff $tariff, DeleteTariff $action): RedirectResponse
    {
        $this->authorize('delete', $tariff);
        $action->handle($tariff);

        return to_route('products.tariffs.index')
            ->with('success', __('tarifa_eliminada'));
    }
}
