<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use Illuminate\Support\Facades\DB;

class DeleteProfitMarginProductExclusion
{
    public function handle(ProfitMarginProductExclusion $exclusion): void
    {
        DB::transaction(fn () => $exclusion->delete());
    }
}
