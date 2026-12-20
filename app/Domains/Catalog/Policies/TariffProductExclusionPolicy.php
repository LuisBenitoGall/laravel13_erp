<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class TariffProductExclusionPolicy
{
    public function viewAny(User $user, Tariff $tariff): bool
    {
        return Gate::forUser($user)->allows('update', $tariff);
    }

    public function create(User $user, Tariff $tariff): bool
    {
        return Gate::forUser($user)->allows('update', $tariff);
    }

    public function update(User $user, TariffProductExclusion $exclusion): bool
    {
        return $user->can('tariffs.update') && $exclusion->belongsToCurrentCompany();
    }

    public function delete(User $user, TariffProductExclusion $exclusion): bool
    {
        return $this->update($user, $exclusion);
    }
}
