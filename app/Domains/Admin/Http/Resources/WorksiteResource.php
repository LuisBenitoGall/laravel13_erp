<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Models\Worksite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Worksite */
class WorksiteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'billing_center' => (bool) $this->billing_center,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'created_by_name' => $this->relationLoaded('creator') ? $this->creator?->name : null,
            'updated_by_name' => $this->relationLoaded('updater') ? $this->updater?->name : null,
        ];
    }
}
