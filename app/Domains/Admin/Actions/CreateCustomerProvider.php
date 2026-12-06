<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Support\NormalizeCustomerPricing;
use Illuminate\Support\Facades\DB;

class CreateCustomerProvider
{
    /**
     * @param  array{
     *     customer_id: int,
     *     pricing_mode?: string|CustomerPricingMode,
     *     discount_rates?: list<float|int|string>|null,
     *     margin_rate?: string|float|int|null
     * }  $data
     */
    public function handle(array $data): CustomerProvider
    {
        return DB::transaction(function () use ($data): CustomerProvider {
            $mode = NormalizeCustomerPricing::resolveMode($data['pricing_mode'] ?? null);

            return CustomerProvider::query()->create([
                'customer_id' => (int) $data['customer_id'],
                'pricing_mode' => $mode,
                ...NormalizeCustomerPricing::fields($mode, $data),
            ]);
        });
    }
}
