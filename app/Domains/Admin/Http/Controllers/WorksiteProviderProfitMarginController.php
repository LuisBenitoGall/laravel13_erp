<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\AssignWorksiteProviderProfitMargin;
use App\Domains\Admin\Actions\DetachWorksiteProviderProfitMargin;
use App\Domains\Admin\Actions\SetDefaultWorksiteProviderProfitMargin;
use App\Domains\Admin\Http\Requests\StoreWorksiteProviderProfitMarginRequest;
use App\Domains\Admin\Http\Requests\UpdateWorksiteProviderProfitMarginRequest;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use App\Domains\Admin\Support\WorksiteProfitMarginPoolPayload;
use App\Domains\Admin\Support\WorksiteTariffAuthorization;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pool de márgenes CC×provider (provider = sesión) bajo worksites/{id}/profit-margins*.
 */
class WorksiteProviderProfitMarginController extends Controller
{
    public function index(int $worksite): JsonResponse
    {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);

        return response()->json(WorksiteProfitMarginPoolPayload::for($worksiteModel));
    }

    public function store(
        StoreWorksiteProviderProfitMarginRequest $request,
        int $worksite,
        AssignWorksiteProviderProfitMargin $action,
    ): RedirectResponse {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);
        $action->handle($worksiteModel, (int) $request->validated('profit_margin_id'));

        return back()->with('success', __('margen_beneficio_asignado'));
    }

    public function update(
        UpdateWorksiteProviderProfitMarginRequest $request,
        int $worksite,
        WorksiteProviderProfitMargin $worksiteProviderProfitMargin,
        SetDefaultWorksiteProviderProfitMargin $action,
    ): RedirectResponse {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);
        $assignment = $this->resolveAssignment($worksiteModel, $worksiteProviderProfitMargin);
        $action->handle($worksiteModel, $assignment);

        return back()->with('success', __('margen_beneficio_default_actualizado'));
    }

    public function destroy(
        int $worksite,
        WorksiteProviderProfitMargin $worksiteProviderProfitMargin,
        DetachWorksiteProviderProfitMargin $action,
    ): RedirectResponse {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);
        $assignment = $this->resolveAssignment($worksiteModel, $worksiteProviderProfitMargin);
        $action->handle($worksiteModel, $assignment);

        return back()->with('success', __('margen_beneficio_desasignado'));
    }

    private function resolveAuthorizedWorksite(int $worksiteId): Worksite
    {
        $worksite = WorksiteTariffAuthorization::findWorksite($worksiteId);

        if (! WorksiteTariffAuthorization::allowsManage(request()->user(), $worksite)) {
            throw new AccessDeniedHttpException;
        }

        return $worksite;
    }

    private function resolveAssignment(
        Worksite $worksite,
        WorksiteProviderProfitMargin $assignment,
    ): WorksiteProviderProfitMargin {
        $providerId = app(CurrentCompany::class)->id();

        if (
            (int) $assignment->worksite_id !== (int) $worksite->id
            || $providerId === null
            || (int) $assignment->provider_id !== (int) $providerId
        ) {
            throw new NotFoundHttpException;
        }

        return $assignment;
    }
}
