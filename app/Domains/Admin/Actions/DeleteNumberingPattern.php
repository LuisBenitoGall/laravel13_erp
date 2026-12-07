<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\NumberingPattern;
use Illuminate\Support\Facades\DB;

class DeleteNumberingPattern
{
    /** Soft delete: los productos conservan su `ref` y la FK; el contador no se reutiliza. */
    public function handle(NumberingPattern $pattern): void
    {
        DB::transaction(fn () => $pattern->delete());
    }
}
