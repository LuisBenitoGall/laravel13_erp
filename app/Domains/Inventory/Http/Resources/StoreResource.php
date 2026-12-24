<?php

namespace App\Domains\Inventory\Http\Resources;

use App\Domains\Inventory\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Store */
class StoreResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $town = $this->town;
        $province = $town?->province;
        $country = $province?->country;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type->value,
            'featured' => (bool) $this->featured,
            'status' => $this->status->value,
            'address' => $this->address,
            'cp' => $this->cp,
            'town_id' => $this->town_id,
            'town_name' => $town?->name,
            'province_id' => $province?->id,
            'province_name' => $province?->name,
            'country_id' => $country?->id,
            'country_name' => $country?->name,
            'length_m' => $this->length_m !== null ? (string) $this->length_m : null,
            'width_m' => $this->width_m !== null ? (string) $this->width_m : null,
            'height_m' => $this->height_m !== null ? (string) $this->height_m : null,
            'usable_volume' => $this->usable_volume !== null ? (string) $this->usable_volume : null,
            'usable_volume_manual' => (bool) $this->usable_volume_manual,
            'has_map' => (bool) $this->has_map,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
