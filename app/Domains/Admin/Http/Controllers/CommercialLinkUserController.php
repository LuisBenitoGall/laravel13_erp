<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateOrLinkTutoredCompanyContact;
use App\Domains\Admin\Actions\DetachTutoredCompanyContact;
use App\Domains\Admin\Actions\UpdateTutoredCompanyContact;
use App\Domains\Admin\Http\Requests\CommercialLinkUserTableRequest;
use App\Domains\Admin\Http\Requests\StoreCommercialLinkUserRequest;
use App\Domains\Admin\Http\Requests\UpdateCommercialLinkUserRequest;
use App\Domains\Admin\Http\Resources\CommercialLinkUserResource;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Tab Usuarios del Edit Cliente / Proveedor: contactos (`user_companies`) de la Company
 * contraparte. Lectura con `customers.update` / `providers.update`; alta, edición y detach
 * solo si la contraparte está tutelada por la sesión (authz en FormRequests / destroy).
 */
class CommercialLinkUserController extends Controller
{
    public function tableForCustomer(
        CommercialLinkUserTableRequest $request,
        CustomerProvider $customerProvider,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listContacts($request, CommercialLinkCounterpart::forCustomer($customerProvider), $table);
    }

    public function tableForProvider(
        CommercialLinkUserTableRequest $request,
        int $provider,
        TableBuilder $table,
    ): JsonResponse {
        return $this->listContacts($request, CommercialLinkCounterpart::forProvider($provider), $table);
    }

    public function storeForCustomer(
        StoreCommercialLinkUserRequest $request,
        CustomerProvider $customerProvider,
        CreateOrLinkTutoredCompanyContact $action,
    ): RedirectResponse {
        return $this->storeContact($request, CommercialLinkCounterpart::forCustomer($customerProvider), $action);
    }

    public function storeForProvider(
        StoreCommercialLinkUserRequest $request,
        int $provider,
        CreateOrLinkTutoredCompanyContact $action,
    ): RedirectResponse {
        return $this->storeContact($request, CommercialLinkCounterpart::forProvider($provider), $action);
    }

    public function updateForCustomer(
        UpdateCommercialLinkUserRequest $request,
        CustomerProvider $customerProvider,
        int $user,
        UpdateTutoredCompanyContact $action,
    ): RedirectResponse {
        return $this->updateContact($request, CommercialLinkCounterpart::forCustomer($customerProvider), $user, $action);
    }

    public function updateForProvider(
        UpdateCommercialLinkUserRequest $request,
        int $provider,
        int $user,
        UpdateTutoredCompanyContact $action,
    ): RedirectResponse {
        return $this->updateContact($request, CommercialLinkCounterpart::forProvider($provider), $user, $action);
    }

    public function destroyForCustomer(
        CustomerProvider $customerProvider,
        int $user,
        DetachTutoredCompanyContact $action,
    ): RedirectResponse {
        return $this->detachContact(CommercialLinkCounterpart::forCustomer($customerProvider), $user, $action);
    }

    public function destroyForProvider(
        int $provider,
        int $user,
        DetachTutoredCompanyContact $action,
    ): RedirectResponse {
        return $this->detachContact(CommercialLinkCounterpart::forProvider($provider), $user, $action);
    }

    private function listContacts(
        CommercialLinkUserTableRequest $request,
        CommercialLinkCounterpart $counterpart,
        TableBuilder $table,
    ): JsonResponse {
        $query = User::query()
            ->join('user_companies', 'user_companies.user_id', '=', 'users.id')
            ->where('user_companies.company_id', $counterpart->company->id)
            ->select(['users.*', 'user_companies.position as position'])
            ->with('phones');

        if ($request->sorts() === []) {
            $query->orderBy('users.name')->orderBy('users.surname');
        }

        return $table->for($query)
            ->searchable(['users.name', 'users.surname', 'users.email', 'user_companies.position'])
            ->request($request)
            ->filterUsing('full_name', function (Builder $builder, string $type, mixed $value): void {
                $term = trim((string) $value);

                if ($term === '') {
                    return;
                }

                $builder->where(function (Builder $q) use ($term): void {
                    $q->where('users.name', 'like', "%{$term}%")
                        ->orWhere('users.surname', 'like', "%{$term}%");
                });
            })
            ->through(CommercialLinkUserResource::class)
            ->json();
    }

    private function storeContact(
        StoreCommercialLinkUserRequest $request,
        CommercialLinkCounterpart $counterpart,
        CreateOrLinkTutoredCompanyContact $action,
    ): RedirectResponse {
        /** @var array{name: string, surname?: string|null, email: string, position?: string|null} $data */
        $data = $request->validated();

        $result = $action->handle($counterpart->company, $data);

        return back()->with('success', __($result['flash_key']));
    }

    private function updateContact(
        UpdateCommercialLinkUserRequest $request,
        CommercialLinkCounterpart $counterpart,
        int $userId,
        UpdateTutoredCompanyContact $action,
    ): RedirectResponse {
        /** @var array{name: string, surname?: string|null, position?: string|null} $data */
        $data = $request->validated();

        $action->handle($counterpart->company, $counterpart->findUser($userId), $data);

        return back()->with('success', __('usuario_actualizado'));
    }

    private function detachContact(
        CommercialLinkCounterpart $counterpart,
        int $userId,
        DetachTutoredCompanyContact $action,
    ): RedirectResponse {
        abort_unless($counterpart->allowsManageUsers(request()->user()), 403);

        $action->handle($counterpart->company, $counterpart->findUser($userId));

        return back()->with('success', __('usuario_desvinculado_empresa'));
    }
}
