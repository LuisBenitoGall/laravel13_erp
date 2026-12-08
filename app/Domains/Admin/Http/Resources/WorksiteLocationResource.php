<?php

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Admin\Models\WorksiteLocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorksiteLocation */
class WorksiteLocationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $town = $this->town;
        $province = $town?->province;
        $country = $province?->country;

        $locality = trim(($this->cp ?? '').' '.($town->name ?? ''));

        return [
            'id' => $this->id,
            'worksite_id' => $this->worksite_id,
            'address' => $this->address,
            'cp' => $this->cp,
            'town_id' => $this->town_id,
            'town_name' => $town?->name,
            'province_id' => $province?->id,
            'province_name' => $province?->name,
            'country_id' => $country?->id,
            'country_name' => $country?->name,
            'address_label' => implode(', ', array_filter(
                [$this->address, $locality, $province?->name, $country?->name],
                fn (?string $part): bool => $part !== null && $part !== '',
            )),
            'featured' => (bool) $this->featured,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
