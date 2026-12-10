<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\CustomerProviderTariff;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Tariff;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignCustomerProviderTariff
{
    public function handle(CustomerProvider $customerProvider, int $tariffId): CustomerProviderTariff
    {
        return DB::transaction(function () use ($customerProvider, $tariffId): CustomerProviderTariff {
            $tariff = Tariff::query()->whereKey($tariffId)->first();

            if ($tariff === null) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_no_encontrada'),
                ]);
            }

            if ((int) $tariff->company_id !== (int) $customerProvider->provider_id) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_ajena_al_tenant'),
                ]);
            }

            if ($tariff->status !== TariffStatus::Active) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_inactiva'),
                ]);
            }

            $duplicate = CustomerProviderTariff::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->where('tariff_id', $tariffId)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_ya_asignada'),
                ]);
            }

            $isFirst = ! CustomerProviderTariff::query()
                ->where('customer_provider_id', $customerProvider->id)
                ->exists();

            $assignment = CustomerProviderTariff::query()->create([
                'customer_provider_id' => $customerProvider->id,
                'tariff_id' => $tariffId,
                'is_default' => $isFirst,
            ]);

            if ($isFirst && $customerProvider->pricing_mode === CustomerPricingMode::None) {
                $customerProvider->forceFill([
                    'pricing_mode' => CustomerPricingMode::Discount,
                ])->save();
            }

            return $assignment->refresh();
        });
    }
}
