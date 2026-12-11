<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetDefaultCustomerProviderProfitMargin
{
    public function handle(
        CustomerProvider $customerProvider,
        CustomerProviderProfitMargin $assignment,
    ): CustomerProviderProfitMargin {
        return DB::transaction(function () use ($customerProvider, $assignment): CustomerProviderProfitMargin {
            if ((int) $assignment->customer_provider_id !== (int) $customerProvider->id) {
                throw ValidationException::withMessages([
                    'assignment' => __('asignacion_margen_ajena'),
                ]);
            }

            CustomerProviderProfitMargin::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->where('is_default', true)
                ->whereKeyNot($assignment->id)
                ->update(['is_default' => false]);

            $assignment->forceFill(['is_default' => true])->save();

            return $assignment->refresh();
        });
    }
}
