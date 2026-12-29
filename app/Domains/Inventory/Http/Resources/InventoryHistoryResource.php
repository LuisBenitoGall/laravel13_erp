<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Support\StockBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Stock */
class InventoryHistoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $binCode = $this->resource->getAttribute('bin_code') ?? $this->bin?->code;

        return [
            'id' => $this->id,
            'created_at' => $this->created_at?->toIso8601String(),
            'store_id' => $this->store_id,
            'store_name' => $this->resource->getAttribute('store_name') ?? $this->store?->name,
            'stock_movement_id' => $this->stock_movement_id,
            'movement_name' => $this->resource->getAttribute('movement_name') ?? $this->movement?->name,
            'quantity' => StockBalance::signedQty($this->resource),
            'result' => StockBalance::format($this->result),
            'bin_code' => $binCode !== null && $binCode !== '' ? $binCode : null,
        ];
    }
}
