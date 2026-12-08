<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\WorksiteLocation;
use Illuminate\Support\Facades\DB;

class DeleteWorksiteLocation
{
    public function handle(WorksiteLocation $location): void
    {
        DB::transaction(fn () => $location->delete());
    }
}
