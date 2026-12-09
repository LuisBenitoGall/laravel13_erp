<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateWorkplace;
use App\Domains\Admin\Actions\DeleteWorkplace;
use App\Domains\Admin\Actions\ToggleWorkplaceStatus;
use App\Domains\Admin\Actions\UpdateWorkplace;
use App\Domains\Admin\Enums\WorkplaceStatus;
use App\Domains\Admin\Http\Requests\CommercialLinkWorkplaceTableRequest;
use App\Domains\Admin\Http\Requests\StoreCommercialLinkWorkplaceRequest;
use App\Domains\Admin\Http\Requests\ToggleCommercialLinkWorkplaceStatusRequest;
use App\Domains\Admin\Http\Requests\UpdateCommercialLinkWorkplaceRequest;
use App\Domains\Admin\Http\Resources\WorkplaceResource;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Workplace;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Domains\Admin\Support\WorkplaceTableFilters;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Tab Centros de trabajo del Edit Cliente / Proveedor: sedes de la Company
 * contraparte (R-TEN-10). Lectura: circuito.view + workplaces.view.
 * Mutación: circuito.update + (tutora|propia) + workplaces.*.
 */
class CommercialLinkWorkplaceController extends Controller
{
    public function tableForCustomer(
        CommercialLinkWorkplaceTableRequest $request,
        CustomerProvider $customerProvider,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listWorkplaces(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $table,
        );
    }

    public function tableForProvider(
        CommercialLinkWorkplaceTableRequest $request,
        int $provider,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listWorkplaces(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $table,
        );
    }

    public function storeForCustomer(
        StoreCommercialLinkWorkplaceRequest $request,
        CustomerProvider $customerProvider,
        CreateWorkplace $action,
    ): RedirectResponse {
        return $this->storeWorkplace(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $action,
        );
    }

    public function storeForProvider(
        StoreCommercialLinkWorkplaceRequest $request,
        int $provider,
        CreateWorkplace $action,
    ): RedirectResponse {
        return $this->storeWorkplace(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $action,
        );
    }

    public function updateForCustomer(
        UpdateCommercialLinkWorkplaceRequest $request,
        CustomerProvider $customerProvider,
        int $workplace,
        UpdateWorkplace $action,
    ): RedirectResponse {
        return $this->updateWorkplace(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $workplace,
            $action,
        );
    }

    public function updateForProvider(
        UpdateCommercialLinkWorkplaceRequest $request,
        int $provider,
        int $workplace,
        UpdateWorkplace $action,
    ): RedirectResponse {
        return $this->updateWorkplace(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $workplace,
            $action,
        );
    }

    public function updateStatusForCustomer(
        ToggleCommercialLinkWorkplaceStatusRequest $request,
        CustomerProvider $customerProvider,
        int $workplace,
        ToggleWorkplaceStatus $action,
    ): JsonResponse {
        return $this->toggleStatus(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $workplace,
            $action,
        );
    }

    public function updateStatusForProvider(
        ToggleCommercialLinkWorkplaceStatusRequest $request,
        int $provider,
        int $workplace,
        ToggleWorkplaceStatus $action,
    ): JsonResponse {
        return $this->toggleStatus(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $workplace,
            $action,
        );
    }

    public function destroyForCustomer(
        CustomerProvider $customerProvider,
        int $workplace,
        DeleteWorkplace $action,
    ): RedirectResponse {
        return $this->destroyWorkplace(
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $workplace,
            $action,
        );
    }

    public function destroyForProvider(
        int $provider,
        int $workplace,
        DeleteWorkplace $action,
    ): RedirectResponse {
        return $this->destroyWorkplace(
            CommercialLinkCounterpart::forProvider($provider),
            $workplace,
            $action,
        );
    }

    private function listWorkplaces(
        CommercialLinkWorkplaceTableRequest $request,
        CommercialLinkCounterpart $counterpart,
        TableBuilder $table,
    ): JsonResponse {
        $query = Workplace::query()
            ->withoutGlobalScope('company')
            ->where('company_id', $counterpart->company->id)
            ->with(['town.province.country']);

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, WorkplaceStatus::Active, 'name');
        }

        return WorkplaceTableFilters::apply(
            $table->for($query)
                ->searchable(['name', 'cp', 'address'])
                ->request($request),
        )
            ->through(WorkplaceResource::class)
            ->json();
    }

    private function storeWorkplace(
        StoreCommercialLinkWorkplaceRequest $request,
        CommercialLinkCounterpart $counterpart,
        CreateWorkplace $action,
    ): RedirectResponse {
        $action->handle($request->validated(), $counterpart->company);

        return back()->with('success', __('centro_trabajo_creado'));
    }

    private function updateWorkplace(
        UpdateCommercialLinkWorkplaceRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $workplaceId,
        UpdateWorkplace $action,
    ): RedirectResponse {
        $action->handle($counterpart->findWorkplace($workplaceId), $request->validated());

        return back()->with('success', __('centro_trabajo_actualizado'));
    }

    private function toggleStatus(
        ToggleCommercialLinkWorkplaceStatusRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $workplaceId,
        ToggleWorkplaceStatus $action,
    ): JsonResponse {
        $status = $request->validated('status');

        $workplace = $action->handle(
            $counterpart->findWorkplace($workplaceId),
            is_string($status) ? WorkplaceStatus::from($status) : null,
        );

        return response()->json([
            'status' => $workplace->status->value,
        ]);
    }

    private function destroyWorkplace(
        CommercialLinkCounterpart $counterpart,
        int $workplaceId,
        DeleteWorkplace $action,
    ): RedirectResponse {
        $user = request()->user();
        abort_unless(
            $counterpart->allowsUpdate($user)
            && $counterpart->ownsOrTutorsCounterpart()
            && ($user?->can('workplaces.delete') ?? false),
            403,
        );

        $action->handle($counterpart->findWorkplace($workplaceId));

        return back()->with('success', __('centro_trabajo_eliminado'));
    }
}
