<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Catalog\Models\Tariff;
use App\Models\User;

class TariffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tariffs.view');
    }

    public function view(User $user, Tariff $tariff): bool
    {
        return $user->can('tariffs.viewAny') && $tariff->belongsToCurrentCompany();
    }

    public function create(User $user): bool
    {
        return $user->can('tariffs.create');
    }

    public function update(User $user, Tariff $tariff): bool
    {
        return $user->can('tariffs.update') && $tariff->belongsToCurrentCompany();
    }

    public function delete(User $user, Tariff $tariff): bool
    {
        return $user->can('tariffs.delete') && $tariff->belongsToCurrentCompany();
    }
}
