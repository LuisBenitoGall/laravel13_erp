<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class ProfitMarginProductExclusionPolicy
{
    public function viewAny(User $user, ProfitMargin $profitMargin): bool
    {
        return Gate::forUser($user)->allows('update', $profitMargin);
    }

    public function create(User $user, ProfitMargin $profitMargin): bool
    {
        return Gate::forUser($user)->allows('update', $profitMargin);
    }

    public function update(User $user, ProfitMarginProductExclusion $exclusion): bool
    {
        return $user->can('profit-margins.update') && $exclusion->belongsToCurrentCompany();
    }

    public function delete(User $user, ProfitMarginProductExclusion $exclusion): bool
    {
        return $this->update($user, $exclusion);
    }
}
