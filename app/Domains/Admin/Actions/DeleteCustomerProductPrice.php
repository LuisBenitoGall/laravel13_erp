<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\CustomerProductPrice;
use App\Domains\Admin\Support\AssertCustomerProductPriceScope;
use Illuminate\Support\Facades\DB;

class DeleteCustomerProductPrice
{
    public function handle(CustomerProductPrice $row): void
    {
        DB::transaction(function () use ($row): void {
            $row->loadMissing('customerProvider');
            AssertCustomerProductPriceScope::customerProviderIsCurrentTenant($row->customerProvider);
            $row->delete();
        });
    }
}
