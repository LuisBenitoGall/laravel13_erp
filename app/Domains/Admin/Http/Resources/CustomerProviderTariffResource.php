<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Models\CustomerProviderTariff;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CustomerProviderTariff */
class CustomerProviderTariffResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $tariff = $this->relationLoaded('tariff') ? $this->tariff : null;

        return [
            'id' => $this->id,
            'customer_provider_id' => $this->customer_provider_id,
            'tariff_id' => $this->tariff_id,
            'is_default' => $this->is_default,
            'tariff_name' => $tariff?->name,
            'discount_rate' => $tariff !== null ? (string) $tariff->discount_rate : null,
            'tariff_status' => $tariff?->status?->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
