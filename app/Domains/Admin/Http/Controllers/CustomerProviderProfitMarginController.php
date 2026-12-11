<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\AssignCustomerProviderProfitMargin;
use App\Domains\Admin\Actions\DetachCustomerProviderProfitMargin;
use App\Domains\Admin\Actions\SetDefaultCustomerProviderProfitMargin;
use App\Domains\Admin\Http\Requests\StoreCustomerProviderProfitMarginRequest;
use App\Domains\Admin\Http\Requests\UpdateCustomerProviderProfitMarginRequest;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pool de márgenes del vínculo cliente (solo Edit customers; no Providers).
 */
class CustomerProviderProfitMarginController extends Controller
{
    public function store(
        StoreCustomerProviderProfitMarginRequest $request,
        CustomerProvider $customerProvider,
        AssignCustomerProviderProfitMargin $action,
    ): RedirectResponse {
        $this->ensureCustomerCircuit($customerProvider);

        $action->handle($customerProvider, (int) $request->validated('profit_margin_id'));

        return back()->with('success', __('margen_beneficio_asignado'));
    }

    public function update(
        UpdateCustomerProviderProfitMarginRequest $request,
        CustomerProvider $customerProvider,
        CustomerProviderProfitMargin $customerProviderProfitMargin,
        SetDefaultCustomerProviderProfitMargin $action,
    ): RedirectResponse {
        $this->ensureCustomerCircuit($customerProvider);
        $assignment = $this->resolveAssignment($customerProvider, $customerProviderProfitMargin);

        $action->handle($customerProvider, $assignment);

        return back()->with('success', __('margen_beneficio_default_actualizado'));
    }

    public function destroy(
        CustomerProvider $customerProvider,
        CustomerProviderProfitMargin $customerProviderProfitMargin,
        DetachCustomerProviderProfitMargin $action,
    ): RedirectResponse {
        $this->authorize('update', $customerProvider);
        $this->ensureCustomerCircuit($customerProvider);
        $assignment = $this->resolveAssignment($customerProvider, $customerProviderProfitMargin);

        $action->handle($customerProvider, $assignment);

        return back()->with('success', __('margen_beneficio_desasignado'));
    }

    private function ensureCustomerCircuit(CustomerProvider $customerProvider): void
    {
        if (! $customerProvider->belongsToCurrentCompany()) {
            throw new NotFoundHttpException;
        }
    }

    private function resolveAssignment(
        CustomerProvider $customerProvider,
        CustomerProviderProfitMargin $assignment,
    ): CustomerProviderProfitMargin {
        if ((int) $assignment->customer_provider_id !== (int) $customerProvider->id) {
            throw new NotFoundHttpException;
        }

        return $assignment;
    }
}
