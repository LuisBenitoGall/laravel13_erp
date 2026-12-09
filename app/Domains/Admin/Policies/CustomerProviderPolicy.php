<?php

namespace App\Domains\Admin\Policies;

use App\Domains\Admin\Models\CustomerProvider;
use App\Models\User;

/**
 * Clientes (`customers.*`): la sesión es el vendedor (`provider_id`).
 * Proveedores (`providers.*`, métodos `*AsCustomer`): la sesión es el comprador (`customer_id`).
 */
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

    public function viewAnyAsCustomer(User $user): bool
    {
        return $user->can('providers.view');
    }

    public function viewAsCustomer(User $user, CustomerProvider $customerProvider): bool
    {
        return $user->can('providers.viewAny') && $customerProvider->isCustomerOfCurrentCompany();
    }

    public function createAsCustomer(User $user): bool
    {
        return $user->can('providers.create');
    }

    public function updateAsCustomer(User $user, CustomerProvider $customerProvider): bool
    {
        return $user->can('providers.update') && $customerProvider->isCustomerOfCurrentCompany();
    }

    public function deleteAsCustomer(User $user, CustomerProvider $customerProvider): bool
    {
        return $user->can('providers.delete') && $customerProvider->isCustomerOfCurrentCompany();
    }
}
