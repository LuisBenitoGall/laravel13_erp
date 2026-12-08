<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\WorksiteLocation;
use Illuminate\Support\Facades\DB;

class ToggleWorksiteLocationStatus
{
    public function handle(WorksiteLocation $location, ?WorksiteLocationStatus $status = null): WorksiteLocation
    {
        return DB::transaction(function () use ($location, $status): WorksiteLocation {
            $location->update([
                'status' => $status ?? ($location->status === WorksiteLocationStatus::Active
                    ? WorksiteLocationStatus::Inactive
                    : WorksiteLocationStatus::Active),
            ]);

            return $location->refresh();
        });
    }
}
