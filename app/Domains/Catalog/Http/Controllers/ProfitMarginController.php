<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Actions\CreateProfitMargin;
use App\Domains\Catalog\Actions\DeleteProfitMargin;
use App\Domains\Catalog\Actions\UpdateProfitMargin;
use App\Domains\Catalog\Actions\UpdateProfitMarginStatus;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Http\Requests\ProfitMarginTableRequest;
use App\Domains\Catalog\Http\Requests\StoreProfitMarginRequest;
use App\Domains\Catalog\Http\Requests\UpdateProfitMarginRequest;
use App\Domains\Catalog\Http\Requests\UpdateProfitMarginStatusRequest;
use App\Domains\Catalog\Http\Resources\ProfitMarginResource;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Support\PremiumProductInertiaData;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProfitMarginController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', ProfitMargin::class);

        return Inertia::render('Catalog/ProfitMargins/Index');
    }

    public function table(ProfitMarginTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', ProfitMargin::class);

        $query = ProfitMargin::query();

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, ProfitMarginStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name', 'slug', 'description'])
            ->request($request)
            ->through(ProfitMarginResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', ProfitMargin::class);

        return Inertia::render('Catalog/ProfitMargins/Create');
    }

    public function store(StoreProfitMarginRequest $request, CreateProfitMargin $action): RedirectResponse
    {
        $profitMargin = $action->handle($request->validated());

        return to_route('products.profit-margins.edit', $profitMargin)
            ->with('success', __('margen_beneficio_creado'));
    }

    public function edit(ProfitMargin $profitMargin): InertiaResponse
    {
        $this->authorize('update', $profitMargin);

        return Inertia::render('Catalog/ProfitMargins/Edit', [
            'profitMargin' => ProfitMarginResource::make($profitMargin)->resolve(),
            'premium_products' => PremiumProductInertiaData::forProfitMargin($profitMargin),
            'can' => [
                'update' => request()->user()?->can('update', $profitMargin) ?? false,
            ],
        ]);
    }

    public function update(
        UpdateProfitMarginRequest $request,
        ProfitMargin $profitMargin,
        UpdateProfitMargin $action,
    ): RedirectResponse {
        $action->handle($profitMargin, $request->validated());

        return back()->with('success', __('margen_beneficio_actualizado'));
    }

    public function updateStatus(
        UpdateProfitMarginStatusRequest $request,
        ProfitMargin $profitMargin,
        UpdateProfitMarginStatus $action,
    ): JsonResponse {
        $status = ProfitMarginStatus::from($request->validated('status'));
        $updated = $action->handle($profitMargin, $status);

        return response()->json([
            'status' => $updated->status->value,
        ]);
    }

    public function destroy(ProfitMargin $profitMargin, DeleteProfitMargin $action): RedirectResponse
    {
        $this->authorize('delete', $profitMargin);
        $action->handle($profitMargin);

        return to_route('products.profit-margins.index')
            ->with('success', __('margen_beneficio_eliminado'));
    }
}
