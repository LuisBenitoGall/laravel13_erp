<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ToggleStockMovementStatus
{
    public function handle(StockMovement $stockMovement, ?StockMovementStatus $status = null): StockMovement
    {
        return DB::transaction(function () use ($stockMovement, $status): StockMovement {
            $stockMovement->update([
                'status' => $status ?? ($stockMovement->status === StockMovementStatus::Active
                    ? StockMovementStatus::Inactive
                    : StockMovementStatus::Active),
            ]);

            return $stockMovement->refresh();
        });
    }
}
