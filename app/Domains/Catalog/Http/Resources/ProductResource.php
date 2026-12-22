<?php

namespace App\Domains\Catalog\Http\Resources;

use App\Domains\Catalog\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'ref' => $this->ref,
            'manual_ref' => $this->manual_ref,
            'numbering_pattern_id' => $this->numbering_pattern_id,
            'family_id' => $this->family_id,
            'moq' => (string) $this->moq,
            'sale_increment' => (string) $this->sale_increment,
            'stock_management' => (bool) $this->stock_management,
            'batch_management' => (bool) $this->batch_management,
            'category_ids' => $this->whenLoaded(
                'categories',
                fn () => $this->categories->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                [],
            ),
            'tag_ids' => $this->whenLoaded(
                'tags',
                fn () => $this->tags->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                [],
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
