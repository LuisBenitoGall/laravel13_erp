<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateProviderLink;
use App\Domains\Admin\Actions\DeleteCustomerProvider;
use App\Domains\Admin\Actions\UpdateCommercialLinkCodes;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Http\Requests\ProviderTableRequest;
use App\Domains\Admin\Http\Requests\StoreProviderRequest;
use App\Domains\Admin\Http\Requests\UpdateProviderLinkCodesRequest;
use App\Domains\Admin\Http\Resources\CommercialLinkCodesResource;
use App\Domains\Admin\Http\Resources\ProviderResource;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Support\ActiveNumberingPatternOptions;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * «Mis proveedores»: filas `customer_providers` con `customer_id` = sesión.
 * El global scope `provider_id` del modelo NO aplica aquí (D3): se consulta sin él
 * y se acota explícitamente por `customer_id` (R-TEN-05).
 */
class ProviderController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAnyAsCustomer', CustomerProvider::class);

        return Inertia::render('Admin/Providers/Index');
    }

    public function table(ProviderTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAnyAsCustomer', CustomerProvider::class);

        $query = $this->ownedQuery()
            ->join('companies', 'companies.id', '=', 'customer_providers.provider_id')
            ->whereNull('companies.deleted_at')
            ->select([
                'customer_providers.*',
                'companies.name as provider_name',
                'companies.nif as provider_nif',
            ]);

        if ($request->sorts() === []) {
            $query->orderBy('companies.name');
        }

        return $table->for($query)
            ->searchable(['companies.name', 'companies.nif'])
            ->request($request)
            ->through(ProviderResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('createAsCustomer', CustomerProvider::class);

        return Inertia::render('Admin/Providers/Create', [
            'provider_options' => $this->providerOptions(),
        ]);
    }

    public function store(StoreProviderRequest $request, CreateProviderLink $action): RedirectResponse
    {
        $provider = $action->handle($request->linkPayload());

        return to_route('admin.providers.edit', $provider->id)
            ->with('success', __('proveedor_creado'));
    }

    public function edit(int $provider): InertiaResponse
    {
        $row = $this->findOwned($provider);
        $this->authorize('updateAsCustomer', $row);
        $row->load([
            'provider:id,name,tradename,nif,tutored_by_company_id',
            'customerNumberingPattern:id,name',
            'providerNumberingPattern:id,name',
        ]);

        return Inertia::render('Admin/Providers/Edit', [
            'provider' => ProviderResource::make($row)->resolve(),
            'codes' => CommercialLinkCodesResource::make($row)->resolve(),
            'pattern_options' => $row->provider_numbering_pattern_id === null
                && $row->legacy_provider_code === null
                ? ActiveNumberingPatternOptions::for(NumberingDocType::Provider)
                : [],
            'can' => [
                'delete' => request()->user()?->can('deleteAsCustomer', $row) ?? false,
                'manage_users' => CommercialLinkCounterpart::forProvider($row->id)
                    ->allowsManageUsers(request()->user()),
                'manage_workplaces' => CommercialLinkCounterpart::forProvider($row->id)
                    ->allowsManageWorkplaces(request()->user()),
                'create_worksites' => CommercialLinkCounterpart::forProvider($row->id)
                    ->allowsCreateWorksites(request()->user()),
                'manage_worksites' => CommercialLinkCounterpart::forProvider($row->id)
                    ->allowsManageWorksites(request()->user()),
            ],
        ]);
    }

    public function updateCodes(UpdateProviderLinkCodesRequest $request, UpdateCommercialLinkCodes $action): RedirectResponse
    {
        $action->handle($request->link(), $request->ownSide(), $request->validated());

        return back()->with('success', __('codigos_actualizados'));
    }

    public function destroy(int $provider, DeleteCustomerProvider $action): RedirectResponse
    {
        $row = $this->findOwned($provider);
        $this->authorize('deleteAsCustomer', $row);

        $action->handle($row);

        return to_route('admin.providers.index')
            ->with('success', __('proveedor_eliminado'));
    }

    /**
     * @return Builder<CustomerProvider>
     */
    private function ownedQuery(): Builder
    {
        return CustomerProvider::query()
            ->withoutGlobalScope('company')
            ->where('customer_providers.customer_id', app(CurrentCompany::class)->id());
    }

    private function findOwned(int $id): CustomerProvider
    {
        return $this->ownedQuery()->whereKey($id)->firstOrFail();
    }

    /**
     * Companies vinculables como proveedor: con NIF, no cerradas, distintas de la sesión
     * y sin vínculo vivo previo donde la sesión ya compra a esa company.
     *
     * @return list<array{value: string, label: string}>
     */
    private function providerOptions(): array
    {
        $sessionId = app(CurrentCompany::class)->id();

        if ($sessionId === null) {
            return [];
        }

        $linkedIds = $this->ownedQuery()->pluck('provider_id')->all();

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
