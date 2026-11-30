<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Unit;
use Illuminate\Support\Facades\DB;

class SetDefaultUnit
{
    public function handle(Unit $unit): Unit
    {
        return DB::transaction(function () use ($unit): Unit {
            Unit::query()
                ->where('is_default', true)
                ->whereKeyNot($unit->id)
                ->update(['is_default' => false]);

            $unit->forceFill(['is_default' => true])->save();

            return $unit->refresh();
        });
    }
}
