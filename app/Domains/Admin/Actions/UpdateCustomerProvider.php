<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Support\NormalizeCustomerPricing;
use Illuminate\Support\Facades\DB;

class UpdateCustomerProvider
{
    /**
     * @param  array{
     *     pricing_mode: string|CustomerPricingMode,
     *     discount_rates?: list<float|int|string>|null,
     *     margin_rate?: string|float|int|null
     * }  $data
     */
    public function handle(CustomerProvider $customerProvider, array $data): CustomerProvider
    {
        return DB::transaction(function () use ($customerProvider, $data): CustomerProvider {
            $previousMode = $customerProvider->pricing_mode;
            $mode = NormalizeCustomerPricing::resolveMode($data['pricing_mode']);

            $customerProvider->forceFill([
                'pricing_mode' => $mode,
                ...NormalizeCustomerPricing::fields($mode, $data),
            ])->save();

            if ($previousMode !== $mode) {
                Worksite::query()
                    ->where('customer_provider_id', $customerProvider->id)
                    ->update([
                        'discount_rates' => null,
                        'margin_rate' => null,
                        'updated_at' => now(),
                        'updated_by' => auth()->id(),
                    ]);
            }

            return $customerProvider->refresh();
        });
    }
}
