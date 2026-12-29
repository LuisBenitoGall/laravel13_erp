<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Support\StockBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Stock */
class StoreStockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Stock $stock */
        $stock = $this->resource;
        $mapped = $stock->store_bin_id !== null;
        $productName = $stock->getAttribute('product_name') ?? $stock->product?->name;
        $binCode = $stock->getAttribute('bin_code') ?? $stock->bin?->code;

        return [
            'id' => $stock->id,
            'product_id' => $stock->product_id,
            'product_name' => $productName,
            'store_bin_id' => $stock->store_bin_id,
            'bin_code' => $mapped ? $binCode : null,
            'quantity' => StockBalance::format($stock->getAttribute('quantity') ?? $stock->result),
            'unit_name' => $mapped ? null : $stock->unit?->name,
        ];
    }
}
