<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\BulkDeleteWorksiteLocations;
use App\Domains\Admin\Actions\BulkUpdateWorksiteLocationStatus;
use App\Domains\Admin\Actions\CreateWorksiteLocation;
use App\Domains\Admin\Actions\DeleteWorksiteLocation;
use App\Domains\Admin\Actions\ToggleWorksiteLocationStatus;
use App\Domains\Admin\Actions\UpdateWorksiteLocation;
use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Http\Requests\BulkDeleteCommercialLinkWorksiteLocationsRequest;
use App\Domains\Admin\Http\Requests\BulkUpdateCommercialLinkWorksiteLocationStatusRequest;
use App\Domains\Admin\Http\Requests\CommercialLinkWorksiteLocationTableRequest;
use App\Domains\Admin\Http\Requests\StoreCommercialLinkWorksiteLocationRequest;
use App\Domains\Admin\Http\Requests\ToggleCommercialLinkWorksiteLocationStatusRequest;
use App\Domains\Admin\Http\Requests\UpdateCommercialLinkWorksiteLocationRequest;
use App\Domains\Admin\Http\Resources\WorksiteLocationResource;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Drill-down Direcciones del tab CC en Edit Cliente/Proveedor (R-TEN-10).
 * Authz D2 espejo worksites: table view; create abierto en tutelada;
 * lifecycle solo tutora|propia.
 */
class CommercialLinkWorksiteLocationController extends Controller
{
    public function tableForCustomer(
        CommercialLinkWorksiteLocationTableRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listLocations(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $table,
        );
    }

    public function tableForProvider(
        CommercialLinkWorksiteLocationTableRequest $request,
        int $provider,
        int $worksite,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listLocations(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $table,
        );
    }

    public function storeForCustomer(
        StoreCommercialLinkWorksiteLocationRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        CreateWorksiteLocation $action,
    ): RedirectResponse {
        return $this->storeLocation(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $action,
        );
    }

    public function storeForProvider(
        StoreCommercialLinkWorksiteLocationRequest $request,
        int $provider,
        int $worksite,
        CreateWorksiteLocation $action,
    ): RedirectResponse {
        return $this->storeLocation(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $action,
        );
    }

    public function updateForCustomer(
        UpdateCommercialLinkWorksiteLocationRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        int $location,
        UpdateWorksiteLocation $action,
    ): RedirectResponse {
        return $this->updateLocation(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $location,
            $action,
        );
    }

    public function updateForProvider(
        UpdateCommercialLinkWorksiteLocationRequest $request,
        int $provider,
        int $worksite,
        int $location,
        UpdateWorksiteLocation $action,
    ): RedirectResponse {
        return $this->updateLocation(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $location,
            $action,
        );
    }

    public function updateStatusForCustomer(
        ToggleCommercialLinkWorksiteLocationStatusRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        int $location,
        ToggleWorksiteLocationStatus $action,
    ): JsonResponse {
        return $this->toggleStatus(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $location,
            $action,
        );
    }

    public function updateStatusForProvider(
        ToggleCommercialLinkWorksiteLocationStatusRequest $request,
        int $provider,
        int $worksite,
        int $location,
        ToggleWorksiteLocationStatus $action,
    ): JsonResponse {
        return $this->toggleStatus(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $location,
            $action,
        );
    }

    public function destroyForCustomer(
        CustomerProvider $customerProvider,
        int $worksite,
        int $location,
        DeleteWorksiteLocation $action,
    ): RedirectResponse {
        return $this->destroyLocation(
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $location,
            $action,
        );
    }

    public function destroyForProvider(
        int $provider,
        int $worksite,
        int $location,
        DeleteWorksiteLocation $action,
    ): RedirectResponse {
        return $this->destroyLocation(
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $location,
            $action,
        );
    }

    public function bulkStatusForCustomer(
        BulkUpdateCommercialLinkWorksiteLocationStatusRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        BulkUpdateWorksiteLocationStatus $action,
    ): RedirectResponse {
        return $this->bulkStatus(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $action,
        );
    }

    public function bulkStatusForProvider(
        BulkUpdateCommercialLinkWorksiteLocationStatusRequest $request,
        int $provider,
        int $worksite,
        BulkUpdateWorksiteLocationStatus $action,
    ): RedirectResponse {
        return $this->bulkStatus(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $action,
        );
    }

    public function bulkDeleteForCustomer(
        BulkDeleteCommercialLinkWorksiteLocationsRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        BulkDeleteWorksiteLocations $action,
    ): RedirectResponse {
        return $this->bulkDelete(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $action,
        );
    }

    public function bulkDeleteForProvider(
        BulkDeleteCommercialLinkWorksiteLocationsRequest $request,
        int $provider,
        int $worksite,
        BulkDeleteWorksiteLocations $action,
    ): RedirectResponse {
        return $this->bulkDelete(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $action,
        );
    }

    private function listLocations(
        CommercialLinkWorksiteLocationTableRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        TableBuilder $table,
    ): JsonResponse {
        $worksite = $counterpart->findWorksite($worksiteId);

        $query = WorksiteLocation::query()
            ->withoutGlobalScope('company')
            ->where('worksite_id', $worksite->id)
            ->where('company_id', $counterpart->company->id)
            ->with(['town.province.country']);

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

    private function storeLocation(
        StoreCommercialLinkWorksiteLocationRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        CreateWorksiteLocation $action,
    ): RedirectResponse {
        $action->handle($counterpart->findWorksite($worksiteId), $request->validated());

        return back()->with('success', __('direccion_creada'));
    }

    private function updateLocation(
        UpdateCommercialLinkWorksiteLocationRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        int $locationId,
        UpdateWorksiteLocation $action,
    ): RedirectResponse {
        $worksite = $counterpart->findWorksite($worksiteId);
        $action->handle($counterpart->findWorksiteLocation($worksite, $locationId), $request->validated());

        return back()->with('success', __('direccion_actualizada'));
    }

    private function toggleStatus(
        ToggleCommercialLinkWorksiteLocationStatusRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        int $locationId,
        ToggleWorksiteLocationStatus $action,
    ): JsonResponse {
        $status = $request->validated('status');
        $worksite = $counterpart->findWorksite($worksiteId);

        $location = $action->handle(
            $counterpart->findWorksiteLocation($worksite, $locationId),
            is_string($status) ? WorksiteLocationStatus::from($status) : null,
        );

        return response()->json([
            'status' => $location->status->value,
        ]);
    }

    private function destroyLocation(
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        int $locationId,
        DeleteWorksiteLocation $action,
    ): RedirectResponse {
        $user = request()->user();
        abort_unless(
            $counterpart->allowsUpdate($user)
            && $counterpart->ownsOrTutorsCounterpart()
            && ($user?->can('worksites.delete') ?? false),
            403,
        );

        $worksite = $counterpart->findWorksite($worksiteId);
        $action->handle($counterpart->findWorksiteLocation($worksite, $locationId));

        return back()->with('success', __('direccion_eliminada'));
    }

    private function bulkStatus(
        BulkUpdateCommercialLinkWorksiteLocationStatusRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        BulkUpdateWorksiteLocationStatus $action,
    ): RedirectResponse {
        /** @var list<int> $ids */
        $ids = array_map('intval', $request->validated('ids'));
        $status = WorksiteLocationStatus::from($request->validated('status'));

        $action->handle($counterpart->findWorksite($worksiteId), $ids, $status);

        return back()->with(
            'success',
            __($status === WorksiteLocationStatus::Active ? 'direcciones_activadas' : 'direcciones_desactivadas'),
        );
    }

    private function bulkDelete(
        BulkDeleteCommercialLinkWorksiteLocationsRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        BulkDeleteWorksiteLocations $action,
    ): RedirectResponse {
        /** @var list<int> $ids */
        $ids = array_map('intval', $request->validated('ids'));

        $action->handle($counterpart->findWorksite($worksiteId), $ids);

        return back()->with('success', __('direcciones_eliminadas'));
    }
}
