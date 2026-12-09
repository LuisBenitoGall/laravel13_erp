<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\Worksite;
use Illuminate\Support\Facades\DB;

class BulkUpdateWorksiteLocationStatus
{
    public function __construct(private ToggleWorksiteLocationStatus $toggle) {}

    /**
     * Solo direcciones de ese Worksite (ids ajenos se ignoran).
     *
     * @param  list<int>  $ids
     * @return int Number of status updates applied
     */
    public function handle(Worksite $worksite, array $ids, WorksiteLocationStatus $status): int
    {
        return (int) DB::transaction(function () use ($worksite, $ids, $status): int {
            $locations = $worksite->locations()
                ->withoutGlobalScope('company')
                ->whereKey($ids)
                ->get();

            foreach ($locations as $location) {
                $this->toggle->handle($location, $status);
            }

            return $locations->count();
        });
    }
}
