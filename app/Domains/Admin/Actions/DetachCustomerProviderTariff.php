<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderTariff;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DetachCustomerProviderTariff
{
    public function handle(
        CustomerProvider $customerProvider,
        CustomerProviderTariff $assignment,
    ): void {
        DB::transaction(function () use ($customerProvider, $assignment): void {
            if ((int) $assignment->customer_provider_id !== (int) $customerProvider->id) {
                throw ValidationException::withMessages([
                    'assignment' => __('asignacion_tarifa_ajena'),
                ]);
            }

            $wasDefault = $assignment->is_default;
            $assignment->delete();

            $remaining = CustomerProviderTariff::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->orderByDesc('id')
                ->get();

            if ($remaining->isEmpty()) {
                if ($customerProvider->pricing_mode === CustomerPricingMode::Discount) {
                    $customerProvider->forceFill([
                        'pricing_mode' => CustomerPricingMode::None,
                    ])->save();
                }

                return;
            }

            if ($wasDefault && ! $remaining->contains(fn (CustomerProviderTariff $row): bool => $row->is_default)) {
                $remaining->first()->forceFill(['is_default' => true])->save();
            }
        });
    }
}
