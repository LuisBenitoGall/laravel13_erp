<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\NumberingPattern;
use Illuminate\Support\Facades\DB;

/**
 * ≤1 patrón por defecto por (company, doc_type): desmarca el resto.
 */
class MarkDefaultNumberingPattern
{
    public function handle(NumberingPattern $pattern): void
    {
        DB::transaction(function () use ($pattern): void {
            NumberingPattern::query()
                ->where('company_id', $pattern->company_id)
                ->where('doc_type', $pattern->doc_type->value)
                ->whereKeyNot($pattern->id)
                ->where('is_default', true)
                ->get()
                ->each(fn (NumberingPattern $other) => $other->update(['is_default' => false]));

            if (! $pattern->is_default) {
                $pattern->update(['is_default' => true]);
            }
        });
    }
}
