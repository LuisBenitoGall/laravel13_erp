<?php

namespace App\Domains\Admin\Policies;

use App\Domains\Admin\Models\StockMovement;
use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock-movements.view');
    }

    public function view(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('stock-movements.viewAny');
    }

    public function create(User $user): bool
    {
        return $user->can('stock-movements.create');
    }

    public function update(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('stock-movements.update');
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('stock-movements.delete');
    }
}
