<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Models\CustomerProvider;

/** Create proveedor: selector `provider_id` XOR alta tutelada; checkbox `also_customer`. */
class StoreProviderRequest extends StoreCommercialLinkRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('createAsCustomer', CustomerProvider::class) ?? false;
    }

    protected function role(): CommercialLinkRole
    {
        return CommercialLinkRole::Provider;
    }
}
