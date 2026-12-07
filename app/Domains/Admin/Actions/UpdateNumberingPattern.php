<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\NumberingPattern;
use Illuminate\Support\Facades\DB;

class UpdateNumberingPattern
{
    public function __construct(
        private readonly MarkDefaultNumberingPattern $markDefault,
    ) {}

    /** @param  array<string, mixed>  $data */
    public function handle(NumberingPattern $pattern, array $data): NumberingPattern
    {
        return DB::transaction(function () use ($pattern, $data): NumberingPattern {
            // Segmentos inmutables tras el alta; slug/doc_type/yearly_reset tampoco se editan.
            unset($data['segments'], $data['slug'], $data['doc_type'], $data['yearly_reset']);

            $pattern->update($data);

            if ($pattern->is_default) {
                $this->markDefault->handle($pattern);
            }

            return $pattern->refresh();
        });
    }
}
