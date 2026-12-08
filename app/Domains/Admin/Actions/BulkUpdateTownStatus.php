<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Province;
use Illuminate\Support\Facades\DB;

class BulkUpdateTownStatus
{
    public function __construct(private ToggleTownStatus $toggle) {}

    /**
     * Solo poblaciones de esa provincia (ids ajenos se ignoran).
     *
     * @param  list<int>  $ids
     * @return int Number of status updates applied
     */
    public function handle(Province $province, array $ids, GeographyStatus $status): int
    {
        return (int) DB::transaction(function () use ($province, $ids, $status): int {
            $towns = $province->towns()->whereKey($ids)->get();

            foreach ($towns as $town) {
                $this->toggle->handle($town, $status);
            }

            return $towns->count();
        });
    }
}
