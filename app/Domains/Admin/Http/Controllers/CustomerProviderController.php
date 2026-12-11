<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateCustomerProvider;
use App\Domains\Admin\Actions\DeleteCustomerProvider;
use App\Domains\Admin\Actions\UpdateCommercialLinkCodes;
use App\Domains\Admin\Actions\UpdateCustomerProvider;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Http\Requests\CustomerProviderTableRequest;
use App\Domains\Admin\Http\Requests\StoreCustomerProviderRequest;
use App\Domains\Admin\Http\Requests\UpdateCustomerLinkCodesRequest;
use App\Domains\Admin\Http\Requests\UpdateCustomerProviderRequest;
use App\Domains\Admin\Http\Resources\CommercialLinkCodesResource;
use App\Domains\Admin\Http\Resources\CustomerProviderProfitMarginResource;
use App\Domains\Admin\Http\Resources\CustomerProviderResource;
use App\Domains\Admin\Http\Resources\CustomerProviderTariffResource;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use App\Domains\Admin\Models\CustomerProviderTariff;
use App\Domains\Admin\Support\ActiveNumberingPatternOptions;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\Tariff;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CustomerProviderController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', CustomerProvider::class);

        return Inertia::render('Admin/Customers/Index');
    }

    public function table(CustomerProviderTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', CustomerProvider::class);

        $query = CustomerProvider::query()
            ->join('companies', 'companies.id', '=', 'customer_providers.customer_id')
            ->whereNull('companies.deleted_at')
            ->select([
                'customer_providers.*',
                'companies.name as customer_name',
            ]);

        if ($request->sorts() === []) {
            $query->orderBy('companies.name');
        }

        return $table->for($query)
            ->searchable(['companies.name'])
            ->request($request)
            ->through(CustomerProviderResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', CustomerProvider::class);

        return Inertia::render('Admin/Customers/Create', [
            'customer_options' => $this->customerOptions(),
        ]);
    }

    public function store(
        StoreCustomerProviderRequest $request,
        CreateCustomerProvider $action,
    ): RedirectResponse {
        $customer = $action->handle($request->linkPayload());

        return to_route('admin.customers.edit', $customer)
            ->with('success', __('cliente_comercial_creado'));
    }

    public function edit(CustomerProvider $customerProvider): InertiaResponse
    {
        $this->authorize('update', $customerProvider);
        $customerProvider->load([
            'customer:id,name,tradename,nif,tutored_by_company_id',
            'customerNumberingPattern:id,name',
            'providerNumberingPattern:id,name',
        ]);

        $assigned = CustomerProviderTariff::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->with('tariff:id,name,discount_rate,status')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $assignedTariffIds = $assigned->pluck('tariff_id')->all();

        $tariffOptions = Tariff::query()
            ->where('company_id', $customerProvider->provider_id)
            ->where('status', TariffStatus::Active)
            ->when($assignedTariffIds !== [], fn ($q) => $q->whereKeyNot($assignedTariffIds))
            ->orderBy('name')
            ->get(['id', 'name', 'discount_rate'])
            ->map(fn (Tariff $tariff): array => [
                'value' => (string) $tariff->id,
                'label' => $tariff->name.' ('.(string) $tariff->discount_rate.' %)',
            ])
            ->values()
            ->all();

        $assignedMargins = CustomerProviderProfitMargin::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->with('profitMargin:id,name,margin_rate,status')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $assignedMarginIds = $assignedMargins->pluck('profit_margin_id')->all();

        $profitMarginOptions = ProfitMargin::query()
            ->where('company_id', $customerProvider->provider_id)
            ->where('status', ProfitMarginStatus::Active)
            ->when($assignedMarginIds !== [], fn ($q) => $q->whereKeyNot($assignedMarginIds))
            ->orderBy('name')
            ->get(['id', 'name', 'margin_rate'])
            ->map(fn (ProfitMargin $margin): array => [
                'value' => (string) $margin->id,
                'label' => $margin->name.' ('.(string) $margin->margin_rate.' %)',
            ])
            ->values()
            ->all();

        $canUpdate = request()->user()?->can('update', $customerProvider) ?? false;

        return Inertia::render('Admin/Customers/Edit', [
            'customer' => CustomerProviderResource::make($customerProvider)->resolve(),
            'codes' => CommercialLinkCodesResource::make($customerProvider)->resolve(),
            'pattern_options' => $customerProvider->customer_numbering_pattern_id === null
                && $customerProvider->legacy_customer_code === null
                ? ActiveNumberingPatternOptions::for(NumberingDocType::Customer)
                : [],
            'assigned_tariffs' => CustomerProviderTariffResource::collection($assigned)->resolve(),
            'tariff_options' => $tariffOptions,
            'assigned_profit_margins' => CustomerProviderProfitMarginResource::collection($assignedMargins)->resolve(),
            'profit_margin_options' => $profitMarginOptions,
            'can' => [
                'delete' => request()->user()?->can('delete', $customerProvider) ?? false,
                'manage_users' => CommercialLinkCounterpart::forCustomer($customerProvider)
                    ->allowsManageUsers(request()->user()),
                'manage_workplaces' => CommercialLinkCounterpart::forCustomer($customerProvider)
                    ->allowsManageWorkplaces(request()->user()),
                'create_worksites' => CommercialLinkCounterpart::forCustomer($customerProvider)
                    ->allowsCreateWorksites(request()->user()),
                'manage_worksites' => CommercialLinkCounterpart::forCustomer($customerProvider)
                    ->allowsManageWorksites(request()->user()),
                'manage_tariffs' => $canUpdate,
                'manage_profit_margins' => $canUpdate,
            ],
        ]);
    }

    /** Persistencia de `pricing_mode` desde General (cliente); sin rates libres. */
    public function update(
        UpdateCustomerProviderRequest $request,
        CustomerProvider $customerProvider,
        UpdateCustomerProvider $action,
    ): RedirectResponse {
        $action->handle($customerProvider, $request->validated());

        return back()->with('success', __('cliente_comercial_actualizado'));
    }

    public function updateCodes(
        UpdateCustomerLinkCodesRequest $request,
        CustomerProvider $customerProvider,
        UpdateCommercialLinkCodes $action,
    ): RedirectResponse {
        $action->handle($customerProvider, $request->ownSide(), $request->validated());

        return back()->with('success', __('codigos_actualizados'));
    }

    public function destroy(
        CustomerProvider $customerProvider,
        DeleteCustomerProvider $action,
    ): RedirectResponse {
        $this->authorize('delete', $customerProvider);

        $action->handle($customerProvider);

        return to_route('admin.customers.index')
            ->with('success', __('cliente_comercial_eliminado'));
    }

    /**
     * Companies vinculables como cliente: con NIF, no cerradas, distintas de la sesión
     * y sin vínculo vivo previo (matrices, delegaciones y tuteladas incluidas).
     *
     * @return list<array{value: string, label: string}>
     */
    private function customerOptions(): array
    {
        $sessionId = app(CurrentCompany::class)->id();

        if ($sessionId === null) {
            return [];
        }

        $linkedIds = CustomerProvider::query()
            ->pluck('customer_id')
            ->all();

        return Company::query()
            ->whereIn('status', [CompanyStatus::Active, CompanyStatus::Draft])
            ->whereNotNull('nif')
            ->whereKeyNot($sessionId)
            ->when($linkedIds !== [], fn ($q) => $q->whereNotIn('id', $linkedIds))
            ->orderBy('name')
            ->get(['id', 'name', 'nif'])
            ->map(fn (Company $company): array => [
                'value' => (string) $company->id,
                'label' => $company->nif !== null && $company->nif !== ''
                    ? "{$company->name} ({$company->nif})"
                    : $company->name,
            ])
            ->values()
            ->all();
    }
}
