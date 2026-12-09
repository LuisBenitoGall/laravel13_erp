<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Models\CustomerProvider;

/** Create cliente: selector `customer_id` XOR alta tutelada; checkbox `also_provider`. */
class StoreCustomerProviderRequest extends StoreCommercialLinkRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CustomerProvider::class) ?? false;
    }

    protected function role(): CommercialLinkRole
    {
        return CommercialLinkRole::Customer;
    }
}
