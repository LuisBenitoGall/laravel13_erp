<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Support\LotBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteLot
{
    public function __construct(
        private readonly LotBalance $balances,
    ) {}

    public function handle(Lot $lot): void
    {
        DB::transaction(function () use ($lot): void {
            $locked = Lot::query()->whereKey($lot->id)->lockForUpdate()->first();

            if ($locked === null) {
                abort(404);
            }

            if (! $this->balances->isEmpty($locked, lock: true)) {
                throw ValidationException::withMessages([
                    'lot' => __('lote_no_vacio'),
                ]);
            }

            $locked->delete();
        });
    }
}
