<?php

namespace App\Domains\Catalog\Http\Resources;

use App\Domains\Catalog\Models\TariffProductExclusion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TariffProductExclusion */
class TariffProductExclusionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tariff_id' => $this->tariff_id,
            'product_id' => $this->product_id,
            'product_ref' => $this->product?->ref,
            'product_name' => $this->product?->name,
            'discount_rate' => (string) $this->discount_rate,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
