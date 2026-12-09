<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use Illuminate\Support\Facades\DB;

class BulkDeleteWorksiteLocations
{
    public function __construct(private DeleteWorksiteLocation $delete) {}

    /**
     * Soft delete solo de direcciones de ese Worksite; no promueve otra a principal.
     *
     * @param  list<int>  $ids
     * @return int Number of soft deletes applied
     */
    public function handle(Worksite $worksite, array $ids): int
    {
        return (int) DB::transaction(function () use ($worksite, $ids): int {
            $locations = $worksite->locations()
                ->withoutGlobalScope('company')
                ->whereKey($ids)
                ->get();

            foreach ($locations as $location) {
                $this->delete->handle($location);
            }

            return $locations->count();
        });
    }
}
