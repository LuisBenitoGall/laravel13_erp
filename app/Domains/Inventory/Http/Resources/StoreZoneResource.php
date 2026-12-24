<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\StoreZone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StoreZone */
class StoreZoneResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $hasBins = array_key_exists('has_bins', $this->resource->getAttributes())
            ? (bool) $this->resource->getAttribute('has_bins')
            : $this->bins()->withTrashed()->exists();

        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'code' => $this->code,
            'name' => $this->name,
            'template' => $this->template,
            'segments' => $this->template['segments'] ?? [],
            'has_bins' => (bool) $hasBins,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
