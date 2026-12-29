<?php

namespace App\Domains\Inventory\Policies;

use App\Domains\Inventory\Models\Lot;
use App\Models\User;

class LotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function view(User $user, Lot $lot): bool
    {
        return $user->can('inventory.viewAny') && $lot->belongsToCurrentCompany();
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.create');
    }
}
