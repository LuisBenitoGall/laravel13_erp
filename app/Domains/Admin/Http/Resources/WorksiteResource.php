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
            'customer_provider_id' => $this->customer_provider_id,
            'name' => $this->name,
            'status' => $this->status->value,
            'discount_rates' => $this->discount_rates === null
                ? null
                : array_map(
                    static fn (mixed $rate): string => (string) $rate,
                    $this->discount_rates,
                ),
            'margin_rate' => $this->margin_rate !== null ? (string) $this->margin_rate : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
        ];
    }
}
