<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Worksite;
use Illuminate\Support\Facades\DB;

class ToggleWorksiteStatus
{
    public function handle(Worksite $worksite, ?WorksiteStatus $status = null): Worksite
    {
        return DB::transaction(function () use ($worksite, $status): Worksite {
            $worksite->update([
                'status' => $status ?? ($worksite->status === WorksiteStatus::Active
                    ? WorksiteStatus::Inactive
                    : WorksiteStatus::Active),
            ]);

            return $worksite->refresh();
        });
    }
}
