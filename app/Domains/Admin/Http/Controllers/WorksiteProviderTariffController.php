<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\AssignWorksiteProviderTariff;
use App\Domains\Admin\Actions\DetachWorksiteProviderTariff;
use App\Domains\Admin\Actions\SetDefaultWorksiteProviderTariff;
use App\Domains\Admin\Http\Requests\StoreWorksiteProviderTariffRequest;
use App\Domains\Admin\Http\Requests\UpdateWorksiteProviderTariffRequest;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;
use App\Domains\Admin\Support\WorksiteTariffAuthorization;
use App\Domains\Admin\Support\WorksiteTariffPoolPayload;
use App\Http\Controllers\Controller;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pool de tarifas CC×provider (provider = sesión) bajo worksites/{id}/tariffs*.
 */
class WorksiteProviderTariffController extends Controller
{
    public function index(int $worksite): JsonResponse
    {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);

        return response()->json(WorksiteTariffPoolPayload::for($worksiteModel));
    }

    public function store(
        StoreWorksiteProviderTariffRequest $request,
        int $worksite,
        AssignWorksiteProviderTariff $action,
    ): RedirectResponse {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);
        $action->handle($worksiteModel, (int) $request->validated('tariff_id'));

        return back()->with('success', __('tarifa_asignada'));
    }

    public function update(
        UpdateWorksiteProviderTariffRequest $request,
        int $worksite,
        WorksiteProviderTariff $worksiteProviderTariff,
        SetDefaultWorksiteProviderTariff $action,
    ): RedirectResponse {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);
        $assignment = $this->resolveAssignment($worksiteModel, $worksiteProviderTariff);
        $action->handle($worksiteModel, $assignment);

        return back()->with('success', __('tarifa_default_actualizada'));
    }

    public function destroy(
        int $worksite,
        WorksiteProviderTariff $worksiteProviderTariff,
        DetachWorksiteProviderTariff $action,
    ): RedirectResponse {
        $worksiteModel = $this->resolveAuthorizedWorksite($worksite);
        $assignment = $this->resolveAssignment($worksiteModel, $worksiteProviderTariff);
        $action->handle($worksiteModel, $assignment);

        return back()->with('success', __('tarifa_desasignada'));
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
        WorksiteProviderTariff $assignment,
    ): WorksiteProviderTariff {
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
