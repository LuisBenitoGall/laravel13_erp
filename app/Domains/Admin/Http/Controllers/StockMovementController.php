<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateStockMovement;
use App\Domains\Admin\Actions\DeleteStockMovement;
use App\Domains\Admin\Actions\ToggleStockMovementStatus;
use App\Domains\Admin\Actions\UpdateStockMovement;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Http\Requests\StockMovementTableRequest;
use App\Domains\Admin\Http\Requests\StoreStockMovementRequest;
use App\Domains\Admin\Http\Requests\ToggleStockMovementStatusRequest;
use App\Domains\Admin\Http\Requests\UpdateStockMovementRequest;
use App\Domains\Admin\Http\Resources\StockMovementResource;
use App\Domains\Admin\Models\StockMovement;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class StockMovementController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', StockMovement::class);

        return Inertia::render('Admin/StockMovements/Index');
    }

    public function table(StockMovementTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', StockMovement::class);

        $query = StockMovement::query();

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, StockMovementStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['acronym', 'name'])
            ->request($request)
            ->through(StockMovementResource::class)
            ->json();
    }

    public function store(StoreStockMovementRequest $request, CreateStockMovement $action): RedirectResponse
    {
        $action->handle($request->validated());

        return back()->with('success', __('tipo_de_movimiento_creado'));
    }

    public function update(
        UpdateStockMovementRequest $request,
        StockMovement $stockMovement,
        UpdateStockMovement $action,
    ): RedirectResponse {
        $action->handle($stockMovement, $request->validated());

        return back()->with('success', __('tipo_de_movimiento_actualizado'));
    }

    public function updateStatus(
        ToggleStockMovementStatusRequest $request,
        StockMovement $stockMovement,
        ToggleStockMovementStatus $action,
    ): JsonResponse {
        $status = $request->validated('status');

        $stockMovement = $action->handle(
            $stockMovement,
            is_string($status) ? StockMovementStatus::from($status) : null,
        );

        return response()->json([
            'status' => $stockMovement->status->value,
        ]);
    }

    public function destroy(
        Request $request,
        StockMovement $stockMovement,
        DeleteStockMovement $action,
    ): RedirectResponse|Response {
        $this->authorize('delete', $stockMovement);
        $action->handle($stockMovement);

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return to_route('admin.stock-movements.index')
            ->with('success', __('tipo_de_movimiento_eliminado'));
    }
}
