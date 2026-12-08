<?php

namespace App\Domains\Admin\Policies;

use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Direcciones de Worksite: sin Functionality propia; delega en `worksites.*` del padre.
 * Listado/alta/edición/estado = WorksitePolicy::update; borrado = WorksitePolicy::delete.
 */
class WorksiteLocationPolicy
{
    public function viewAny(User $user, Worksite $worksite): bool
    {
        return Gate::forUser($user)->allows('update', $worksite);
    }

    public function create(User $user, Worksite $worksite): bool
    {
        return Gate::forUser($user)->allows('update', $worksite);
    }

    public function update(User $user, WorksiteLocation $location): bool
    {
        $worksite = $location->worksite;

        return $worksite !== null
            && $location->belongsToCurrentCompany()
            && Gate::forUser($user)->allows('update', $worksite);
    }

    public function delete(User $user, WorksiteLocation $location): bool
    {
        $worksite = $location->worksite;

        return $worksite !== null
            && $location->belongsToCurrentCompany()
            && Gate::forUser($user)->allows('delete', $worksite);
    }
}
