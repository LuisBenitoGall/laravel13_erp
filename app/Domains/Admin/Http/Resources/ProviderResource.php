<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fila de «Mis proveedores»: `customer_id` = sesión; la contraparte es `provider_id`.
 *
 * @mixin CustomerProvider
 */
class ProviderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $joinedName = $this->resource->getAttribute('provider_name');
        if (is_string($joinedName)) {
            $providerName = $joinedName;
        } elseif ($this->relationLoaded('provider')) {
            $providerName = $this->provider?->name;
        } else {
            $providerName = null;
        }

        $joinedNif = $this->resource->getAttribute('provider_nif');
        $provider = $this->relationLoaded('provider') ? $this->provider : null;

        return [
            'id' => $this->id,
            'provider_id' => $this->provider_id,
            'provider_name' => $providerName,
            'provider_nif' => is_string($joinedNif) ? $joinedNif : $provider?->nif,
            'provider_tradename' => $provider?->tradename,
            'provider_is_tutored' => $provider?->isTutored(),
            'b2b' => $this->b2b,
            'b2c' => $this->b2c,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
