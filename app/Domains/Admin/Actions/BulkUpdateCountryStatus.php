<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Country;
use Illuminate\Support\Facades\DB;

class BulkUpdateCountryStatus
{
    public function __construct(private ToggleCountryStatus $toggle) {}

    /**
     * Sin comprobar hijos: el status se aplica a todas las seleccionadas.
     *
     * @param  list<int>  $ids
     * @return int Number of status updates applied
     */
    public function handle(array $ids, GeographyStatus $status): int
    {
        return (int) DB::transaction(function () use ($ids, $status): int {
            $countries = Country::query()->whereKey($ids)->get();

            foreach ($countries as $country) {
                $this->toggle->handle($country, $status);
            }

            return $countries->count();
        });
    }
}
