<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Catalog\Models\ProfitMargin;
use App\Models\User;

class ProfitMarginPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('profit-margins.view');
    }

    public function view(User $user, ProfitMargin $profitMargin): bool
    {
        return $user->can('profit-margins.viewAny') && $profitMargin->belongsToCurrentCompany();
    }

    public function create(User $user): bool
    {
        return $user->can('profit-margins.create');
    }

    public function update(User $user, ProfitMargin $profitMargin): bool
    {
        return $user->can('profit-margins.update') && $profitMargin->belongsToCurrentCompany();
    }

    public function delete(User $user, ProfitMargin $profitMargin): bool
    {
        return $user->can('profit-margins.delete') && $profitMargin->belongsToCurrentCompany();
    }
}
