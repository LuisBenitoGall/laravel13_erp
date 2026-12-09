<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateWorksite;
use App\Domains\Admin\Actions\DeleteWorksite;
use App\Domains\Admin\Actions\ToggleWorksiteStatus;
use App\Domains\Admin\Actions\UpdateWorksite;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Http\Requests\CommercialLinkWorksiteTableRequest;
use App\Domains\Admin\Http\Requests\StoreCommercialLinkWorksiteRequest;
use App\Domains\Admin\Http\Requests\ToggleCommercialLinkWorksiteStatusRequest;
use App\Domains\Admin\Http\Requests\UpdateCommercialLinkWorksiteRequest;
use App\Domains\Admin\Http\Resources\WorksiteResource;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Tab Centros de coste del Edit Cliente / Proveedor: Worksites de la Company
 * contraparte (R-TEN-10). Lectura: circuito.view + worksites.view.
 * Create: circuito.update + worksites.create + (tutelada cualquiera | propia).
 * Lifecycle: circuito.update + (tutora|propia) + worksites.update|delete.
 * Create del tab fuerza Active.
 */
class CommercialLinkWorksiteController extends Controller
{
    public function tableForCustomer(
        CommercialLinkWorksiteTableRequest $request,
        CustomerProvider $customerProvider,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listWorksites(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $table,
        );
    }

    public function tableForProvider(
        CommercialLinkWorksiteTableRequest $request,
        int $provider,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listWorksites(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $table,
        );
    }

    public function storeForCustomer(
        StoreCommercialLinkWorksiteRequest $request,
        CustomerProvider $customerProvider,
        CreateWorksite $action,
    ): RedirectResponse {
        return $this->storeWorksite(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $action,
        );
    }

    public function storeForProvider(
        StoreCommercialLinkWorksiteRequest $request,
        int $provider,
        CreateWorksite $action,
    ): RedirectResponse {
        return $this->storeWorksite(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $action,
        );
    }

    public function updateForCustomer(
        UpdateCommercialLinkWorksiteRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        UpdateWorksite $action,
    ): RedirectResponse {
        return $this->updateWorksite(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $action,
        );
    }

    public function updateForProvider(
        UpdateCommercialLinkWorksiteRequest $request,
        int $provider,
        int $worksite,
        UpdateWorksite $action,
    ): RedirectResponse {
        return $this->updateWorksite(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $action,
        );
    }

    public function updateStatusForCustomer(
        ToggleCommercialLinkWorksiteStatusRequest $request,
        CustomerProvider $customerProvider,
        int $worksite,
        ToggleWorksiteStatus $action,
    ): JsonResponse {
        return $this->toggleStatus(
            $request,
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $action,
        );
    }

    public function updateStatusForProvider(
        ToggleCommercialLinkWorksiteStatusRequest $request,
        int $provider,
        int $worksite,
        ToggleWorksiteStatus $action,
    ): JsonResponse {
        return $this->toggleStatus(
            $request,
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $action,
        );
    }

    public function destroyForCustomer(
        CustomerProvider $customerProvider,
        int $worksite,
        DeleteWorksite $action,
    ): RedirectResponse {
        return $this->destroyWorksite(
            CommercialLinkCounterpart::forCustomer($customerProvider),
            $worksite,
            $action,
        );
    }

    public function destroyForProvider(
        int $provider,
        int $worksite,
        DeleteWorksite $action,
    ): RedirectResponse {
        return $this->destroyWorksite(
            CommercialLinkCounterpart::forProvider($provider),
            $worksite,
            $action,
        );
    }

    private function listWorksites(
        CommercialLinkWorksiteTableRequest $request,
        CommercialLinkCounterpart $counterpart,
        TableBuilder $table,
    ): JsonResponse {
        $query = Worksite::query()
            ->withoutGlobalScope('company')
            ->where('company_id', $counterpart->company->id);

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, WorksiteStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name'])
            ->request($request)
            ->through(WorksiteResource::class)
            ->json();
    }

    private function storeWorksite(
        StoreCommercialLinkWorksiteRequest $request,
        CommercialLinkCounterpart $counterpart,
        CreateWorksite $action,
    ): RedirectResponse {
        $data = $request->validated();
        $data['status'] = WorksiteStatus::Active->value;

        $action->handle($data, $counterpart->company);

        return back()->with('success', __('centro_coste_creado'));
    }

    private function updateWorksite(
        UpdateCommercialLinkWorksiteRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        UpdateWorksite $action,
    ): RedirectResponse {
        $action->handle($counterpart->findWorksite($worksiteId), $request->validated());

        return back()->with('success', __('centro_coste_actualizado'));
    }

    private function toggleStatus(
        ToggleCommercialLinkWorksiteStatusRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        ToggleWorksiteStatus $action,
    ): JsonResponse {
        $status = $request->validated('status');

        $worksite = $action->handle(
            $counterpart->findWorksite($worksiteId),
            is_string($status) ? WorksiteStatus::from($status) : null,
        );

        return response()->json([
            'status' => $worksite->status->value,
        ]);
    }

    private function destroyWorksite(
        CommercialLinkCounterpart $counterpart,
        int $worksiteId,
        DeleteWorksite $action,
    ): RedirectResponse {
        $user = request()->user();
        abort_unless(
            $counterpart->allowsUpdate($user)
            && $counterpart->ownsOrTutorsCounterpart()
            && ($user?->can('worksites.delete') ?? false),
            403,
        );

        $action->handle($counterpart->findWorksite($worksiteId));

        return back()->with('success', __('centro_coste_eliminado'));
    }
}
