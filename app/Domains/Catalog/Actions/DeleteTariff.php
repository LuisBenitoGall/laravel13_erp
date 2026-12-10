<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Tariff;
use Illuminate\Support\Facades\DB;

class DeleteTariff
{
    public function handle(Tariff $tariff): void
    {
        DB::transaction(fn () => $tariff->delete());
    }
}
