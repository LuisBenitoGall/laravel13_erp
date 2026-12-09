<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CommercialLinkCodeSide;
use App\Domains\Admin\Models\CustomerProvider;
use App\Support\Tenancy\CurrentCompany;

/**
 * Mis proveedores (sesión = `customer_id`): lado propio provider_*; llave
 * `providers.update`. Fila fuera del global scope `provider_id`, acotada por `customer_id`.
 */
class UpdateProviderLinkCodesRequest extends UpdateCommercialLinkCodesRequest
{
    private ?CustomerProvider $link = null;

    public function authorize(): bool
    {
        return $this->user()?->can('updateAsCustomer', $this->link()) ?? false;
    }

    public function link(): CustomerProvider
    {
        return $this->link ??= CustomerProvider::query()
            ->withoutGlobalScope('company')
            ->where('customer_providers.customer_id', app(CurrentCompany::class)->id())
            ->whereKey((int) $this->route('provider'))
            ->firstOrFail();
    }

    public function ownSide(): CommercialLinkCodeSide
    {
        return CommercialLinkCodeSide::Provider;
    }
}
