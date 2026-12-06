<?php

namespace App\Domains\Admin\Policies;

use App\Domains\Admin\Models\CustomerProvider;
use App\Models\User;

class CustomerProviderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view');
    }

    public function view(User $user, CustomerProvider $customerProvider): bool
    {
        return $user->can('customers.viewAny') && $customerProvider->belongsToCurrentCompany();
    }

    public function create(User $user): bool
    {
        return $user->can('customers.create');
    }

    public function update(User $user, CustomerProvider $customerProvider): bool
    {
        return $user->can('customers.update') && $customerProvider->belongsToCurrentCompany();
    }

    public function delete(User $user, CustomerProvider $customerProvider): bool
    {
        return $user->can('customers.delete') && $customerProvider->belongsToCurrentCompany();
    }
}
