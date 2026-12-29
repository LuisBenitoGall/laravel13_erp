<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Support\StockBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StoreBin */
class InventoryBinResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'quantity' => StockBalance::format($this->resource->getAttribute('quantity') ?? 0),
        ];
    }
}
