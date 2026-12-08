<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Worksite;
use Illuminate\Support\Facades\DB;

class DeleteWorksite
{
    public function handle(Worksite $worksite): void
    {
        DB::transaction(fn () => $worksite->delete());
    }
}
