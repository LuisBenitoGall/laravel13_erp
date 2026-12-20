<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteProviderProfitMargin;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DetachWorksiteProviderProfitMargin
{
    public function handle(
        Worksite $worksite,
        WorksiteProviderProfitMargin $assignment,
    ): void {
        DB::transaction(function () use ($worksite, $assignment): void {
            $providerId = app(CurrentCompany::class)->id();

            if (
                $providerId === null
                || (int) $assignment->worksite_id !== (int) $worksite->id
                || (int) $assignment->provider_id !== (int) $providerId
            ) {
                throw ValidationException::withMessages([
                    'assignment' => __('asignacion_margen_ajena'),
                ]);
            }

            $wasDefault = $assignment->is_default;
            $assignment->delete();

            $remaining = WorksiteProviderProfitMargin::query()
                ->where('worksite_id', $worksite->id)
                ->where('provider_id', $providerId)
                ->orderByDesc('id')
                ->get();

            if ($remaining->isEmpty()) {
                return;
            }

            if ($wasDefault && ! $remaining->contains(fn (WorksiteProviderProfitMargin $row): bool => $row->is_default)) {
                $remaining->first()->forceFill(['is_default' => true])->save();
            }
        });
    }
}
