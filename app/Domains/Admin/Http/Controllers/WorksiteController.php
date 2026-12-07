<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateWorksite;
use App\Domains\Admin\Actions\UpdateWorksite;
use App\Domains\Admin\Http\Requests\StoreWorksiteRequest;
use App\Domains\Admin\Http\Requests\UpdateWorksiteRequest;
use App\Domains\Admin\Http\Requests\WorksiteTableRequest;
use App\Domains\Admin\Http\Resources\CustomerProviderResource;
use App\Domains\Admin\Http\Resources\WorksiteResource;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class WorksiteController extends Controller
{
    public function index(CustomerProvider $customerProvider): InertiaResponse
    {
        $this->authorize('viewAny', Worksite::class);
        $this->authorize('update', $customerProvider);
        $customerProvider->load('customer:id,name');

        return Inertia::render('Admin/Customers/Worksites/Index', [
            'customer' => CustomerProviderResource::make($customerProvider)->resolve(),
        ]);
    }

    public function table(
        WorksiteTableRequest $request,
        CustomerProvider $customerProvider,
        TableBuilder $table,
    ): JsonResponse {
        $this->authorize('viewAny', Worksite::class);
        $this->authorize('update', $customerProvider);

        $query = Worksite::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->select('worksites.*');

        if ($request->sorts() === []) {
            $query->orderBy('worksites.name');
        }

        return $table->for($query)
            ->searchable(['worksites.name'])
            ->request($request)
            ->through(WorksiteResource::class)
            ->json();
    }

    public function create(CustomerProvider $customerProvider): InertiaResponse
    {
        $this->authorize('create', Worksite::class);
        $this->authorize('update', $customerProvider);
        $customerProvider->load('customer:id,name');

        return Inertia::render('Admin/Customers/Worksites/Create', [
            'customer' => CustomerProviderResource::make($customerProvider)->resolve(),
        ]);
    }

    public function store(
        StoreWorksiteRequest $request,
        CustomerProvider $customerProvider,
        CreateWorksite $action,
    ): RedirectResponse {
        $this->authorize('update', $customerProvider);
        $worksite = $action->handle($customerProvider, $request->validated());

        return to_route('admin.customers.worksites.edit', [$customerProvider, $worksite])
            ->with('success', __('obra_creada'));
    }

    public function edit(CustomerProvider $customerProvider, Worksite $worksite): InertiaResponse
    {
        $this->authorize('update', $worksite);
        $this->authorize('update', $customerProvider);
        abort_unless($worksite->customer_provider_id === $customerProvider->id, 404);

        $customerProvider->load('customer:id,name');

        return Inertia::render('Admin/Customers/Worksites/Edit', [
            'customer' => CustomerProviderResource::make($customerProvider)->resolve(),
            'worksite' => WorksiteResource::make($worksite)->resolve(),
        ]);
    }

    public function update(
        UpdateWorksiteRequest $request,
        CustomerProvider $customerProvider,
        Worksite $worksite,
        UpdateWorksite $action,
    ): RedirectResponse {
        $this->authorize('update', $customerProvider);
        abort_unless($worksite->customer_provider_id === $customerProvider->id, 404);

        $action->handle($worksite, $request->validated());

        return back()->with('success', __('obra_actualizada'));
    }
}
