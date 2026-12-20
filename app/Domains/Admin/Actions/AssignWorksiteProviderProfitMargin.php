<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignWorksiteProviderProfitMargin
{
    public function handle(Worksite $worksite, int $profitMarginId): WorksiteProviderProfitMargin
    {
        return DB::transaction(function () use ($worksite, $profitMarginId): WorksiteProviderProfitMargin {
            $providerId = app(CurrentCompany::class)->id();

            if ($providerId === null) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_ajeno_al_tenant'),
                ]);
            }

            $margin = ProfitMargin::query()->whereKey($profitMarginId)->first();

            if ($margin === null) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_no_encontrado'),
                ]);
            }

            if ((int) $margin->company_id !== (int) $providerId) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_ajeno_al_tenant'),
                ]);
            }

            if ($margin->status !== ProfitMarginStatus::Active) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_inactivo'),
                ]);
            }

            $duplicate = WorksiteProviderProfitMargin::query()
                ->where('worksite_id', $worksite->id)
                ->where('provider_id', $providerId)
                ->where('profit_margin_id', $profitMarginId)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'profit_margin_id' => __('margen_beneficio_ya_asignado'),
                ]);
            }

            $isFirst = ! WorksiteProviderProfitMargin::query()
                ->where('worksite_id', $worksite->id)
                ->where('provider_id', $providerId)
                ->exists();

            return WorksiteProviderProfitMargin::query()->create([
                'worksite_id' => $worksite->id,
                'provider_id' => $providerId,
                'profit_margin_id' => $profitMarginId,
                'is_default' => $isFirst,
            ])->refresh();
        });
    }
}
