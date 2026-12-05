<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Unit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteUnit
{
    public function handle(Unit $unit): void
    {
        if ($unit->is_default) {
            throw ValidationException::withMessages([
                'unit' => __('unidad_default_no_borrable'),
            ]);
        }

        DB::transaction(fn () => $unit->delete());
    }
}
