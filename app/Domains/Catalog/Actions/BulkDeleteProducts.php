<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

class BulkDeleteProducts
{
    public function __construct(private DeleteProduct $delete) {}

    /**
     * @param  list<int>  $ids
     * @return int Number of soft deletes applied
     */
    public function handle(array $ids): int
    {
        return (int) DB::transaction(function () use ($ids): int {
            $count = 0;

            foreach ($ids as $id) {
                $product = Product::query()->find($id);

                if ($product === null) {
                    continue;
                }

                $this->delete->handle($product);
                $count++;
            }

            return $count;
        });
    }
}
