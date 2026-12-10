<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Support\Facades\DB;

class DeleteProfitMargin
{
    public function handle(ProfitMargin $profitMargin): void
    {
        DB::transaction(fn () => $profitMargin->delete());
    }
}
