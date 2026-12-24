<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class UpdateStockMovement
{
    /** @param  array<string, mixed>  $data */
    public function handle(StockMovement $stockMovement, array $data): StockMovement
    {
        return DB::transaction(function () use ($stockMovement, $data): StockMovement {
            unset($data['acronym'], $data['sign']);

            $stockMovement->update($data);

            return $stockMovement->refresh();
        });
    }
}
