<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Support\Facades\DB;

class UpdateProfitMargin
{
    /** @param  array<string, mixed>  $data */
    public function handle(ProfitMargin $profitMargin, array $data): ProfitMargin
    {
        return DB::transaction(function () use ($profitMargin, $data): ProfitMargin {
            // Slug inmutable tras create (design D2).
            unset($data['slug']);

            $profitMargin->update($data);

            return $profitMargin->refresh();
        });
    }
}
