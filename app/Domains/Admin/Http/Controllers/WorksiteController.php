<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateWorksite;
use App\Domains\Admin\Actions\DeleteWorksite;
use App\Domains\Admin\Actions\ToggleWorksiteStatus;
use App\Domains\Admin\Actions\UpdateWorksite;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Http\Requests\StoreWorksiteRequest;
use App\Domains\Admin\Http\Requests\ToggleWorksiteStatusRequest;
use App\Domains\Admin\Http\Requests\UpdateWorksiteRequest;
use App\Domains\Admin\Http\Requests\WorksiteTableRequest;
use App\Domains\Admin\Http\Resources\WorksiteResource;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\WorksiteTariffPoolPayload;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class WorksiteController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', Worksite::class);

        return Inertia::render('Admin/Worksites/Index');
    }

    public function table(WorksiteTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', Worksite::class);

        $query = Worksite::query();

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, WorksiteStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name', 'slug'])
            ->request($request)
            ->filterUsing('billing_center', function (Builder $builder, string $type, mixed $value): void {
                $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

                if ($bool === null && in_array($value, [0, 1, '0', '1'], true)) {
                    $bool = (bool) (int) $value;
                }

                if ($bool === null) {
                    return;
                }

                $operator = in_array($type, ['!=', 'neq'], true) ? '!=' : '=';
                $builder->where('billing_center', $operator, $bool);
            })
            ->through(WorksiteResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Worksite::class);

        return Inertia::render('Admin/Worksites/Create');
    }

    public function store(StoreWorksiteRequest $request, CreateWorksite $action): RedirectResponse
    {
        /** @var array{name: string, billing_center?: bool, status?: string} $data */
        $data = $request->validated();
        $worksite = $action->handle($data);

        return to_route('admin.worksites.edit', $worksite)
            ->with('success', __('centro_coste_creado'));
    }

    public function edit(Worksite $worksite): InertiaResponse
    {
        $this->authorize('update', $worksite);

        $worksite->load(['creator', 'updater']);

        $tariffs = WorksiteTariffPoolPayload::for($worksite);

        return Inertia::render('Admin/Worksites/Edit', [
            'worksite' => WorksiteResource::make($worksite)->resolve(),
            // Principal ON en el modal de alta si el CC aún no tiene direcciones.
            'location_default_featured' => $worksite->locations()->doesntExist(),
            'assigned_tariffs' => $tariffs['assigned_tariffs'],
            'tariff_options' => $tariffs['tariff_options'],
            'can' => [
                'delete' => request()->user()?->can('delete', $worksite) ?? false,
                'manage_tariffs' => request()->user()?->can('update', $worksite) ?? false,
            ],
        ]);
    }

    public function update(
        UpdateWorksiteRequest $request,
        Worksite $worksite,
        UpdateWorksite $action,
    ): RedirectResponse {
        $action->handle($worksite, $request->validated());

        return back()->with('success', __('centro_coste_actualizado'));
    }

    public function updateStatus(
        ToggleWorksiteStatusRequest $request,
        Worksite $worksite,
        ToggleWorksiteStatus $action,
    ): JsonResponse {
        $status = $request->validated('status');

        $worksite = $action->handle(
            $worksite,
            is_string($status) ? WorksiteStatus::from($status) : null,
        );

        return response()->json([
            'status' => $worksite->status->value,
        ]);
    }

    public function destroy(Worksite $worksite, DeleteWorksite $action): RedirectResponse
    {
        $this->authorize('delete', $worksite);
        $action->handle($worksite);

        return to_route('admin.worksites.index')
            ->with('success', __('centro_coste_eliminado'));
    }
}
