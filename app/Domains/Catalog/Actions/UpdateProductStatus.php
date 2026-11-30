<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

class UpdateProductStatus
{
    public function handle(Product $product, ProductStatus $status): Product
    {
        return DB::transaction(function () use ($product, $status): Product {
            $product->forceFill(['status' => $status])->save();

            return $product->refresh();
        });
    }
}
