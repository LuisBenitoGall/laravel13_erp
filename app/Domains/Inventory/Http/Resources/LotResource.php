<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Catalog\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class LotResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $ref = $this->ref ?: $this->manual_ref;

        return [
            'id' => $this->id,
            'product_name' => $this->name,
            'product_ref' => $ref !== null && $ref !== '' ? $ref : null,
            'lots_count' => (int) ($this->resource->getAttribute('lots_count') ?? 0),
        ];
    }
}
