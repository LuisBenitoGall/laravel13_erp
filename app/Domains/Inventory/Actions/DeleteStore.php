<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Models\Store;
use Illuminate\Support\Facades\DB;

class DeleteStore
{
    public function handle(Store $store): void
    {
        DB::transaction(fn () => $store->delete());
    }
}
