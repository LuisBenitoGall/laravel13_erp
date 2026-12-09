<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Models\NumberingPattern;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NumberingPattern */
class NumberingPatternResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'segments' => $this->segments,
            'preview' => $this->resource->preview(),
            'is_default' => $this->is_default,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
