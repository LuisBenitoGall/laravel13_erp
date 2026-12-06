<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateCustomerProvider;
use App\Domains\Admin\Actions\UpdateCustomerProvider;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Http\Requests\CustomerProviderTableRequest;
use App\Domains\Admin\Http\Requests\StoreCustomerProviderRequest;
use App\Domains\Admin\Http\Requests\UpdateCustomerProviderRequest;
use App\Domains\Admin\Http\Resources\CustomerProviderResource;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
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
        $customer = $action->handle($request->validated());

        return to_route('admin.customers.edit', $customer)
            ->with('success', __('cliente_comercial_creado'));
    }

    public function edit(CustomerProvider $customerProvider): InertiaResponse
    {
        $this->authorize('update', $customerProvider);
        $customerProvider->load('customer:id,name');

        return Inertia::render('Admin/Customers/Edit', [
            'customer' => CustomerProviderResource::make($customerProvider)->resolve(),
        ]);
    }

    public function update(
        UpdateCustomerProviderRequest $request,
        CustomerProvider $customerProvider,
        UpdateCustomerProvider $action,
    ): RedirectResponse {
        $action->handle($customerProvider, $request->validated());

        return back()->with('success', __('cliente_comercial_actualizado'));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function customerOptions(): array
    {
        $sessionId = app(CurrentCompany::class)->id();

        $linkedIds = CustomerProvider::query()
            ->pluck('customer_id')
            ->all();

        return Company::query()
            ->where('status', CompanyStatus::Active)
            ->when($sessionId !== null, fn ($q) => $q->where('id', '!=', $sessionId))
            ->when($linkedIds !== [], fn ($q) => $q->whereNotIn('id', $linkedIds))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Company $company): array => [
                'value' => (string) $company->id,
                'label' => $company->name,
            ])
            ->values()
            ->all();
    }
}
