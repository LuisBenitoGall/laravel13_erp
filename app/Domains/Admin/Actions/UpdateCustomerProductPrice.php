<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\CustomerProductPrice;
use App\Domains\Admin\Support\AssertCustomerProductPriceScope;
use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

class UpdateCustomerProductPrice
{
    /**
     * @param  array{
     *     product_id?: int,
     *     worksite_id?: int|null,
     *     price: string|float|int
     * }  $data
     */
    public function handle(CustomerProductPrice $row, array $data): CustomerProductPrice
    {
        return DB::transaction(function () use ($row, $data): CustomerProductPrice {
            $row->loadMissing('customerProvider');
            $customerProvider = $row->customerProvider;
            AssertCustomerProductPriceScope::customerProviderIsCurrentTenant($customerProvider);

            $productId = array_key_exists('product_id', $data)
                ? (int) $data['product_id']
                : $row->product_id;
            $product = Product::query()->findOrFail($productId);

            $worksiteId = array_key_exists('worksite_id', $data)
                ? ($data['worksite_id'] !== null ? (int) $data['worksite_id'] : null)
                : $row->worksite_id;

            AssertCustomerProductPriceScope::productBelongsToProvider($customerProvider, $product);
            AssertCustomerProductPriceScope::worksiteBelongsToProvider($customerProvider, $worksiteId);
            AssertCustomerProductPriceScope::scopeIsUnique(
                $customerProvider,
                $product->id,
                $worksiteId,
                $row->id,
            );

            $price = AssertCustomerProductPriceScope::normalizePrice($data['price']);

            $row->forceFill([
                'product_id' => $product->id,
                'worksite_id' => $worksiteId,
                'price' => $price,
            ])->save();

            return $row->refresh();
        });
    }
}
