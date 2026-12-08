<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Province;
use Illuminate\Support\Facades\DB;

class BulkDeleteTowns
{
    public function __construct(private DeleteTown $delete) {}

    /**
     * Soft delete solo de poblaciones de esa provincia (ids ajenos se ignoran); sin gate de hijos.
     *
     * @param  list<int>  $ids
     * @return int Number of soft deletes applied
     */
    public function handle(Province $province, array $ids): int
    {
        return (int) DB::transaction(function () use ($province, $ids): int {
            $towns = $province->towns()->whereKey($ids)->get();

            foreach ($towns as $town) {
                $this->delete->handle($town);
            }

            return $towns->count();
        });
    }
}
