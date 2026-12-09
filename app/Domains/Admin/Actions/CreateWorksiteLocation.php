<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use Illuminate\Support\Facades\DB;

class CreateWorksiteLocation
{
    /**
     * Primera dirección no eliminada del Worksite → featured; si featured, desmarca hermanas.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Worksite $worksite, array $data): WorksiteLocation
    {
        return DB::transaction(function () use ($worksite, $data): WorksiteLocation {
            // Sin scope de sesión: tab CP / tutelada (company_id = padre ≠ CurrentCompany).
            $siblings = fn () => $worksite->locations()->withoutGlobalScope('company');

            $isFirst = $siblings()->doesntExist();

            $data['status'] ??= WorksiteLocationStatus::Active->value;
            $data['featured'] = $isFirst
                ? true
                : (bool) ($data['featured'] ?? false);

            if ($data['featured']) {
                $siblings()->where('featured', true)->update(['featured' => false]);
            }

            $data['company_id'] = $worksite->company_id;

            /** @var WorksiteLocation $location */
            $location = $siblings()->create($data);

            return $location;
        });
    }
}
