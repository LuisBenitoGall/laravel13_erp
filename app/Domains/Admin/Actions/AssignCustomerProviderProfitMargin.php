<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderProfitMargin;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignCustomerProviderProfitMargin
{
    public function handle(CustomerProvider $customerProvider, int $profitMarginId): CustomerProviderProfitMargin
    {
        return DB::transaction(function () use ($customerProvider, $profitMarginId): CustomerProviderProfitMargin {
            $margin = ProfitMargin::query()->whereKey($profitMarginId)->first();

            if ($margin === null) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_no_encontrado'),
                ]);
            }

            if ((int) $margin->company_id !== (int) $customerProvider->provider_id) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_ajeno_al_tenant'),
                ]);
            }

            if ($margin->status !== ProfitMarginStatus::Active) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_inactivo'),
                ]);
            }

            $duplicate = CustomerProviderProfitMargin::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->where('profit_margin_id', $profitMarginId)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_ya_asignado'),
                ]);
            }

            $isFirst = ! CustomerProviderProfitMargin::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->exists();

            $assignment = CustomerProviderProfitMargin::query()->create([
                'customer_provider_id' => $customerProvider->id,
                'profit_margin_id' => $profitMarginId,
                'is_default' => $isFirst,
            ]);

            if ($isFirst && $customerProvider->pricing_mode === CustomerPricingMode::None) {
                $customerProvider->forceFill([
                    'pricing_mode' => CustomerPricingMode::Margin,
                ])->save();
            }

            return $assignment->refresh();
        });
    }
}
