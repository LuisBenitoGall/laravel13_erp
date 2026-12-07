<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\CustomerProductPrice;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Support\AssertCustomerProductPriceScope;
use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

class CreateCustomerProductPrice
{
    /**
     * @param  array{
     *     product_id: int,
     *     worksite_id?: int|null,
     *     price: string|float|int
     * }  $data
     */
    public function handle(CustomerProvider $customerProvider, array $data): CustomerProductPrice
    {
        return DB::transaction(function () use ($customerProvider, $data): CustomerProductPrice {
            AssertCustomerProductPriceScope::customerProviderIsCurrentTenant($customerProvider);

            $product = Product::query()->findOrFail((int) $data['product_id']);
            $worksiteId = array_key_exists('worksite_id', $data) && $data['worksite_id'] !== null
                ? (int) $data['worksite_id']
                : null;

            AssertCustomerProductPriceScope::productBelongsToProvider($customerProvider, $product);
            AssertCustomerProductPriceScope::worksiteBelongsToProvider($customerProvider, $worksiteId);
            AssertCustomerProductPriceScope::scopeIsUnique(
                $customerProvider,
                $product->id,
                $worksiteId,
            );

            $price = AssertCustomerProductPriceScope::normalizePrice($data['price']);

            return CustomerProductPrice::query()->create([
                'customer_provider_id' => $customerProvider->id,
                'product_id' => $product->id,
                'worksite_id' => $worksiteId,
                'price' => $price,
            ]);
        });
    }
}
