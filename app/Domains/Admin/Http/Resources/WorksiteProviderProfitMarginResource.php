<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorksiteProviderProfitMargin */
class WorksiteProviderProfitMarginResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $margin = $this->relationLoaded('profitMargin') ? $this->profitMargin : null;

        return [
            'id' => $this->id,
            'worksite_id' => $this->worksite_id,
            'provider_id' => $this->provider_id,
            'profit_margin_id' => $this->profit_margin_id,
            'is_default' => $this->is_default,
            'profit_margin_name' => $margin?->name,
            'margin_rate' => $margin !== null ? (string) $margin->margin_rate : null,
            'profit_margin_status' => $margin?->status?->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
