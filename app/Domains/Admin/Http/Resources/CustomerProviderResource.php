<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CustomerProvider */
class CustomerProviderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        // Prefer join alias from table(); fall back to eager relation on Edit (no lazy N+1).
        $joinedName = $this->resource->getAttribute('customer_name');
        if (is_string($joinedName)) {
            $customerName = $joinedName;
        } elseif ($this->relationLoaded('customer')) {
            $customerName = $this->customer?->name;
        } else {
            $customerName = null;
        }

        $customer = $this->relationLoaded('customer') ? $this->customer : null;

        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer_name' => $customerName,
            'customer_tradename' => $customer?->tradename,
            'customer_nif' => $customer?->nif,
            'customer_is_tutored' => $customer?->isTutored(),
            'b2b' => $this->b2b,
            'b2c' => $this->b2c,
            'pricing_mode' => $this->pricing_mode->value,
            'discount_rates' => array_map(
                static fn (mixed $rate): string => (string) $rate,
                $this->discount_rates ?? [],
            ),
            'margin_rate' => $this->margin_rate !== null ? (string) $this->margin_rate : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
