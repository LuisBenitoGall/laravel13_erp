<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\AssignCustomerProviderTariff;
use App\Domains\Admin\Actions\DetachCustomerProviderTariff;
use App\Domains\Admin\Actions\SetDefaultCustomerProviderTariff;
use App\Domains\Admin\Http\Requests\StoreCustomerProviderTariffRequest;
use App\Domains\Admin\Http\Requests\UpdateCustomerProviderTariffRequest;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderTariff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pool de tarifas del vínculo cliente (solo Edit customers; no Providers).
 */
class CustomerProviderTariffController extends Controller
{
    public function store(
        StoreCustomerProviderTariffRequest $request,
        CustomerProvider $customerProvider,
        AssignCustomerProviderTariff $action,
    ): RedirectResponse {
        $this->ensureCustomerCircuit($customerProvider);

        $action->handle($customerProvider, (int) $request->validated('tariff_id'));

        return back()->with('success', __('tarifa_asignada'));
    }

    public function update(
        UpdateCustomerProviderTariffRequest $request,
        CustomerProvider $customerProvider,
        CustomerProviderTariff $customerProviderTariff,
        SetDefaultCustomerProviderTariff $action,
    ): RedirectResponse {
        $this->ensureCustomerCircuit($customerProvider);
        $assignment = $this->resolveAssignment($customerProvider, $customerProviderTariff);

        $action->handle($customerProvider, $assignment);

        return back()->with('success', __('tarifa_default_actualizada'));
    }

    public function destroy(
        CustomerProvider $customerProvider,
        CustomerProviderTariff $customerProviderTariff,
        DetachCustomerProviderTariff $action,
    ): RedirectResponse {
        $this->authorize('update', $customerProvider);
        $this->ensureCustomerCircuit($customerProvider);
        $assignment = $this->resolveAssignment($customerProvider, $customerProviderTariff);

        $action->handle($customerProvider, $assignment);

        return back()->with('success', __('tarifa_desasignada'));
    }

    private function ensureCustomerCircuit(CustomerProvider $customerProvider): void
    {
        // Rutas solo bajo customers; CP ya scoped por BelongsToCompany (provider_id).
        if (! $customerProvider->belongsToCurrentCompany()) {
            throw new NotFoundHttpException;
        }
    }

    private function resolveAssignment(
        CustomerProvider $customerProvider,
        CustomerProviderTariff $assignment,
    ): CustomerProviderTariff {
        if ((int) $assignment->customer_provider_id !== (int) $customerProvider->id) {
            throw new NotFoundHttpException;
        }

        return $assignment;
    }
}
