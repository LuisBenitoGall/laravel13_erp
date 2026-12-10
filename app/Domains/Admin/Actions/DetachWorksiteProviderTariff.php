<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderTariff;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DetachWorksiteProviderTariff
{
    public function handle(
        Worksite $worksite,
        WorksiteProviderTariff $assignment,
    ): void {
        DB::transaction(function () use ($worksite, $assignment): void {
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

            $wasDefault = $assignment->is_default;
            $assignment->delete();

            $remaining = WorksiteProviderTariff::query()
                ->where('worksite_id', $worksite->id)
                ->where('provider_id', $providerId)
                ->orderByDesc('id')
                ->get();

            if ($remaining->isEmpty()) {
                return;
            }

            if ($wasDefault && ! $remaining->contains(fn (WorksiteProviderTariff $row): bool => $row->is_default)) {
                $remaining->first()->forceFill(['is_default' => true])->save();
            }
        });
    }
}
