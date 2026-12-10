<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderTariff;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetDefaultCustomerProviderTariff
{
    public function handle(
        CustomerProvider $customerProvider,
        CustomerProviderTariff $assignment,
    ): CustomerProviderTariff {
        return DB::transaction(function () use ($customerProvider, $assignment): CustomerProviderTariff {
            if ((int) $assignment->customer_provider_id !== (int) $customerProvider->id) {
                throw ValidationException::withMessages([
                    'assignment' => __('asignacion_tarifa_ajena'),
                ]);
            }

            CustomerProviderTariff::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->where('is_default', true)
                ->whereKeyNot($assignment->id)
                ->update(['is_default' => false]);

            $assignment->forceFill(['is_default' => true])->save();

            return $assignment->refresh();
        });
    }
}
