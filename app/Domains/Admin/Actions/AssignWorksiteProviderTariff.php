<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Tariff;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignWorksiteProviderTariff
{
    public function handle(Worksite $worksite, int $tariffId): WorksiteProviderTariff
    {
        return DB::transaction(function () use ($worksite, $tariffId): WorksiteProviderTariff {
            $providerId = app(CurrentCompany::class)->id();

            if ($providerId === null) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_ajena_al_tenant'),
                ]);
            }

            $tariff = Tariff::query()->whereKey($tariffId)->first();

            if ($tariff === null) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_no_encontrada'),
                ]);
            }

            if ((int) $tariff->company_id !== (int) $providerId) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_ajena_al_tenant'),
                ]);
            }

            if ($tariff->status !== TariffStatus::Active) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_inactiva'),
                ]);
            }

            $duplicate = WorksiteProviderTariff::query()
                ->where('worksite_id', $worksite->id)
                ->where('provider_id', $providerId)
                ->where('tariff_id', $tariffId)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'tariff_id' => __('tarifa_ya_asignada'),
                ]);
            }

            $isFirst = ! WorksiteProviderTariff::query()
                ->where('worksite_id', $worksite->id)
                ->where('provider_id', $providerId)
                ->exists();

            return WorksiteProviderTariff::query()->create([
                'worksite_id' => $worksite->id,
                'provider_id' => $providerId,
                'tariff_id' => $tariffId,
                'is_default' => $isFirst,
            ])->refresh();
        });
    }
}
