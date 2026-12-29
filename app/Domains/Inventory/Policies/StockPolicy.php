<?php

namespace App\Domains\Inventory\Policies;

use App\Domains\Inventory\Models\Stock;
use App\Models\User;

class StockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function view(User $user, Stock $stock): bool
    {
        return $user->can('inventory.viewAny') && $stock->belongsToCurrentCompany();
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.create');
    }
}
