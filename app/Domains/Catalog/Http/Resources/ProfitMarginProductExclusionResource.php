<?php

namespace App\Domains\Catalog\Http\Resources;

use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProfitMarginProductExclusion */
class ProfitMarginProductExclusionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'profit_margin_id' => $this->profit_margin_id,
            'product_id' => $this->product_id,
            'product_ref' => $this->product?->ref,
            'product_name' => $this->product?->name,
            'margin_rate' => (string) $this->margin_rate,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
