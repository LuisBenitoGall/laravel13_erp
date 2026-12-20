<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\TariffProductExclusion;
use Illuminate\Support\Facades\DB;

class DeleteTariffProductExclusion
{
    public function handle(TariffProductExclusion $exclusion): void
    {
        DB::transaction(fn () => $exclusion->delete());
    }
}
