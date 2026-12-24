<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\StockMovement;
use App\Domains\Inventory\Models\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteStockMovement
{
    public function handle(StockMovement $stockMovement): void
    {
        if ($stockMovement->isSeeded()) {
            throw ValidationException::withMessages([
                'stock_movement' => __('tipo_movimiento_sembrado_no_borrable'),
            ]);
        }

        $used = Stock::query()
            ->withoutGlobalScope('company')
            ->where('stock_movement_id', $stockMovement->id)
            ->exists();

        if ($used) {
            throw ValidationException::withMessages([
                'stock_movement' => __('tipo_movimiento_usado_no_borrable'),
            ]);
        }

        DB::transaction(fn () => $stockMovement->delete());
    }
}
