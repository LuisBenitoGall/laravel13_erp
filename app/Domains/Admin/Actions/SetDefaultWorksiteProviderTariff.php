<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetDefaultWorksiteProviderTariff
{
    public function handle(
        Worksite $worksite,
        WorksiteProviderTariff $assignment,
    ): WorksiteProviderTariff {
        return DB::transaction(function () use ($worksite, $assignment): WorksiteProviderTariff {
            $providerId = app(CurrentCompany::class)->id();

            if (
                $providerId === null
                || (int) $assignment->worksite_id !== (int) $worksite->id
                || (int) $assignment->provider_id !== (int) $providerId
            ) {
                throw ValidationException::withMessages([
                    'assignment' => __('asignacion_tarifa_ajena'),
                ]);
            }

            WorksiteProviderTariff::query()
                ->where('worksite_id', $worksite->id)
                ->where('provider_id', $providerId)
                ->where('is_default', true)
                ->whereKeyNot($assignment->id)
                ->update(['is_default' => false]);

            $assignment->forceFill(['is_default' => true])->save();

            return $assignment->refresh();
        });
    }
}
