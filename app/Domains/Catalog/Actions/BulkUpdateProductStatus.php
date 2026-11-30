<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

class BulkUpdateProductStatus
{
    public function __construct(private UpdateProductStatus $updateStatus) {}

    /**
     * @param  list<int>  $ids
     * @return int Number of status updates applied
     */
    public function handle(array $ids, ProductStatus $status): int
    {
        return (int) DB::transaction(function () use ($ids, $status): int {
            $count = 0;

            foreach ($ids as $id) {
                $product = Product::query()->find($id);

                if ($product === null) {
                    continue;
                }

                $this->updateStatus->handle($product, $status);
                $count++;
            }

            return $count;
        });
    }
}
