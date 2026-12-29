<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Support\StockBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StoreBin */
class StoreBinResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'store_zone_id' => $this->store_zone_id,
            'code' => $this->code,
            'status' => $this->status->value,
            'quantity' => StockBalance::format($this->resource->getAttribute('quantity') ?? 0),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
