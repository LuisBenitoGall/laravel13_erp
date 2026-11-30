<?php

namespace App\Domains\Catalog\Support;

use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\Tag;

final class ProductQuickViewData
{
    /**
     * @return array{
     *     product: array{id: int, name: string, status: string, type: string},
     *     family: string|null,
     *     categories: list<string>,
     *     tags: list<string>,
     *     featured_url: string|null,
     *     can_edit: bool
     * }
     */
    public function build(Product $product, bool $canEdit): array
    {
        $product->loadMissing(['family:id,name', 'categories:id,name', 'tags:id,name', 'images']);

        $featured = $product->images->firstWhere('featured', true);

        return [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'status' => $product->status->value,
                'type' => $product->type->value,
            ],
            'family' => $product->family?->name,
            'categories' => $product->categories
                ->sortBy(fn (Category $category): string => mb_strtolower($category->name))
                ->values()
                ->map(fn (Category $category): string => $category->name)
                ->all(),
            'tags' => $product->tags
                ->sortBy(fn (Tag $tag): string => mb_strtolower($tag->name))
                ->values()
                ->map(fn (Tag $tag): string => $tag->name)
                ->all(),
            'featured_url' => $featured !== null ? $featured->url() : null,
            'can_edit' => $canEdit,
        ];
    }
}
