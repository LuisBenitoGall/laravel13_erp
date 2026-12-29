<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Support\StockBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Stock */
class InventoryIndexResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->product?->name,
            'store_id' => $this->store_id,
            'store_name' => $this->store?->name,
            'quantity' => StockBalance::format($this->resource->getAttribute('quantity') ?? $this->result),
            'unit_id' => $this->unit_id,
            'unit_name' => $this->unit?->name,
        ];
    }
}
