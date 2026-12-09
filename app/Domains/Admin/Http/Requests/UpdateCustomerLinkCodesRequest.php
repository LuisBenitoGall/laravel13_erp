<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CommercialLinkCodeSide;
use App\Domains\Admin\Models\CustomerProvider;

/** Mis clientes (sesión = `provider_id`): lado propio customer_*; llave `customers.update`. */
class UpdateCustomerLinkCodesRequest extends UpdateCommercialLinkCodesRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->link()) ?? false;
    }

    public function link(): CustomerProvider
    {
        /** @var CustomerProvider $customerProvider */
        $customerProvider = $this->route('customerProvider');

        return $customerProvider;
    }

    public function ownSide(): CommercialLinkCodeSide
    {
        return CommercialLinkCodeSide::Customer;
    }
}
