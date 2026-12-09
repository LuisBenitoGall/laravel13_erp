<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\WorksiteLocation;
use Illuminate\Support\Facades\DB;

class UpdateWorksiteLocation
{
    /** @param  array<string, mixed>  $data */
    public function handle(WorksiteLocation $location, array $data): WorksiteLocation
    {
        return DB::transaction(function () use ($location, $data): WorksiteLocation {
            unset($data['company_id'], $data['worksite_id']);

            if (array_key_exists('featured', $data) && (bool) $data['featured'] === true) {
                WorksiteLocation::query()
                    ->withoutGlobalScope('company')
                    ->where('worksite_id', $location->worksite_id)
                    ->where('featured', true)
                    ->whereKeyNot($location->id)
                    ->update(['featured' => false]);
            }

            $location->update($data);

            return $location->refresh();
        });
    }
}
