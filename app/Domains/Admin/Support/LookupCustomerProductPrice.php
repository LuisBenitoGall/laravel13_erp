<?php

namespace App\Domains\Admin\Support;

use App\Domains\Admin\Models\CustomerProductPrice;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Catalog\Models\Product;

/**
 * Lookup de precio pactado (Fase 3). No aplica PVP ni tarifas F1/F2.
 *
 * @phpstan-type LookupResult array{
 *     row: CustomerProductPrice,
 *     source: 'worksite'|'customer'
 * }
 */
final class LookupCustomerProductPrice
{
    /**
     * @return LookupResult|null
     */
    public function handle(
        CustomerProvider $customerProvider,
        Product $product,
        ?Worksite $worksite = null,
    ): ?array {
        if ($worksite !== null) {
            $byWorksite = CustomerProductPrice::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->where('product_id', $product->id)
                ->where('worksite_id', $worksite->id)
                ->first();

            if ($byWorksite !== null) {
                return [
                    'row' => $byWorksite,
                    'source' => 'worksite',
                ];
            }
        }

        $byCustomer = CustomerProductPrice::query()
            ->where('customer_provider_id', $customerProvider->id)
            ->where('product_id', $product->id)
            ->whereNull('worksite_id')
            ->first();

        if ($byCustomer === null) {
            return null;
        }

        return [
            'row' => $byCustomer,
            'source' => 'customer',
        ];
    }
}
