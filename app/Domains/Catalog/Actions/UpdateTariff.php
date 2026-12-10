<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Models\Tariff;
use Illuminate\Support\Facades\DB;

class UpdateTariff
{
    /** @param  array<string, mixed>  $data */
    public function handle(Tariff $tariff, array $data): Tariff
    {
        return DB::transaction(function () use ($tariff, $data): Tariff {
            // Slug inmutable tras create (design D2).
            unset($data['slug']);

            $tariff->update($data);

            return $tariff->refresh();
        });
    }
}
