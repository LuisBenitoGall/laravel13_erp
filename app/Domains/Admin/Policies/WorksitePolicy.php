<?php

namespace App\Domains\Admin\Policies;

use App\Domains\Admin\Models\Worksite;
use App\Models\User;

class WorksitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('worksites.view');
    }

    public function view(User $user, Worksite $worksite): bool
    {
        return $user->can('worksites.viewAny') && $worksite->belongsToCurrentCompany();
    }

    public function create(User $user): bool
    {
        return $user->can('worksites.create');
    }

    public function update(User $user, Worksite $worksite): bool
    {
        return $user->can('worksites.update') && $worksite->belongsToCurrentCompany();
    }

    public function delete(User $user, Worksite $worksite): bool
    {
        return $user->can('worksites.delete') && $worksite->belongsToCurrentCompany();
    }
}
