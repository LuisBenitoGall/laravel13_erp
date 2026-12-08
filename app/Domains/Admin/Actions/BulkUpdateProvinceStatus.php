<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Country;
use Illuminate\Support\Facades\DB;

class BulkUpdateProvinceStatus
{
    public function __construct(private ToggleProvinceStatus $toggle) {}

    /**
     * Solo provincias de ese país (ids ajenos se ignoran); sin comprobar hijos.
     *
     * @param  list<int>  $ids
     * @return int Number of status updates applied
     */
    public function handle(Country $country, array $ids, GeographyStatus $status): int
    {
        return (int) DB::transaction(function () use ($country, $ids, $status): int {
            $provinces = $country->provinces()->whereKey($ids)->get();

            foreach ($provinces as $province) {
                $this->toggle->handle($province, $status);
            }

            return $provinces->count();
        });
    }
}
