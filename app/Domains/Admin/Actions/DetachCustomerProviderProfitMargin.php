<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DetachCustomerProviderProfitMargin
{
    public function handle(
        CustomerProvider $customerProvider,
        CustomerProviderProfitMargin $assignment,
    ): void {
        DB::transaction(function () use ($customerProvider, $assignment): void {
            if ((int) $assignment->customer_provider_id !== (int) $customerProvider->id) {
                throw ValidationException::withMessages([
                    'assignment' => __('asignacion_margen_ajena'),
                ]);
            }

            $wasDefault = $assignment->is_default;
            $assignment->delete();

            $remaining = CustomerProviderProfitMargin::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->orderByDesc('id')
                ->get();

            if ($remaining->isEmpty()) {
                if ($customerProvider->pricing_mode === CustomerPricingMode::Margin) {
                    $customerProvider->forceFill([
                        'pricing_mode' => CustomerPricingMode::None,
                    ])->save();
                }

                return;
            }

            if ($wasDefault && ! $remaining->contains(fn (CustomerProviderProfitMargin $row): bool => $row->is_default)) {
                $remaining->first()->forceFill(['is_default' => true])->save();
            }
        });
    }
}
