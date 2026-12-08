<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\BulkDeleteWorksiteLocations;
use App\Domains\Admin\Actions\BulkUpdateWorksiteLocationStatus;
use App\Domains\Admin\Actions\CreateWorksiteLocation;
use App\Domains\Admin\Actions\DeleteWorksiteLocation;
use App\Domains\Admin\Actions\ToggleWorksiteLocationStatus;
use App\Domains\Admin\Actions\UpdateWorksiteLocation;
use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Http\Requests\BulkDeleteWorksiteLocationsRequest;
use App\Domains\Admin\Http\Requests\BulkUpdateWorksiteLocationStatusRequest;
use App\Domains\Admin\Http\Requests\StoreWorksiteLocationRequest;
use App\Domains\Admin\Http\Requests\ToggleWorksiteLocationStatusRequest;
use App\Domains\Admin\Http\Requests\UpdateWorksiteLocationRequest;
use App\Domains\Admin\Http\Requests\WorksiteLocationTableRequest;
use App\Domains\Admin\Http\Resources\WorksiteLocationResource;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Direcciones (N) de un Worksite; CRUD nested en el tab Direcciones del Edit.
 * `{location}` se resuelve con scoped binding sobre `Worksite::locations()`.
 */
class WorksiteLocationController extends Controller
{
    public function table(
        WorksiteLocationTableRequest $request,
        Worksite $worksite,
        TableBuilder $table,
    ): JsonResponse {
        $this->authorize('viewAny', [WorksiteLocation::class, $worksite]);

        $query = $worksite->locations()->getQuery()->with(['town.province.country']);

        if ($request->sorts() === []) {
            $query->orderByDesc('featured');
            ActiveFirstOrder::apply($query, WorksiteLocationStatus::Active, 'address');
        }

        return $table->for($query)
            ->searchable(['address', 'cp'])
            ->request($request)
            ->filterUsing('address_label', function (Builder $builder, string $type, mixed $value): void {
                $term = trim((string) $value);

                if ($term === '') {
                    return;
                }

                $builder->where(function (Builder $q) use ($term): void {
                    $q->where('address', 'like', "%{$term}%")
                        ->orWhere('cp', 'like', "%{$term}%")
                        ->orWhereHas('town', fn (Builder $town) => $town->where('name', 'like', "%{$term}%"));
                });
            })
            ->through(WorksiteLocationResource::class)
            ->json();
    }

    public function store(
        StoreWorksiteLocationRequest $request,
        Worksite $worksite,
        CreateWorksiteLocation $action,
    ): RedirectResponse {
        $action->handle($worksite, $request->validated());

        return back()->with('success', __('direccion_creada'));
    }

    public function update(
        UpdateWorksiteLocationRequest $request,
        Worksite $worksite,
        WorksiteLocation $location,
        UpdateWorksiteLocation $action,
    ): RedirectResponse {
        $action->handle($location, $request->validated());

        return back()->with('success', __('direccion_actualizada'));
    }

    public function updateStatus(
        ToggleWorksiteLocationStatusRequest $request,
        Worksite $worksite,
        WorksiteLocation $location,
        ToggleWorksiteLocationStatus $action,
    ): JsonResponse {
        $status = $request->validated('status');

        $location = $action->handle(
            $location,
            is_string($status) ? WorksiteLocationStatus::from($status) : null,
        );

        return response()->json([
            'status' => $location->status->value,
        ]);
    }

    public function destroy(
        Worksite $worksite,
        WorksiteLocation $location,
        DeleteWorksiteLocation $action,
    ): RedirectResponse {
        $this->authorize('delete', $location);
        $action->handle($location);

        return back()->with('success', __('direccion_eliminada'));
    }

    public function bulkStatus(
        BulkUpdateWorksiteLocationStatusRequest $request,
        Worksite $worksite,
        BulkUpdateWorksiteLocationStatus $action,
    ): RedirectResponse {
        /** @var list<int> $ids */
        $ids = array_map('intval', $request->validated('ids'));
        $status = WorksiteLocationStatus::from($request->validated('status'));

        $action->handle($worksite, $ids, $status);

        return back()->with(
            'success',
            __($status === WorksiteLocationStatus::Active ? 'direcciones_activadas' : 'direcciones_desactivadas'),
        );
    }

    public function bulkDelete(
        BulkDeleteWorksiteLocationsRequest $request,
        Worksite $worksite,
        BulkDeleteWorksiteLocations $action,
    ): RedirectResponse {
        /** @var list<int> $ids */
        $ids = array_map('intval', $request->validated('ids'));

        $action->handle($worksite, $ids);

        return back()->with('success', __('direcciones_eliminadas'));
    }
}
