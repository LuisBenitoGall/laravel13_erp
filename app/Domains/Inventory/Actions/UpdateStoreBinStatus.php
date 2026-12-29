<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StockBalance;
use App\Domains\Inventory\Support\StoreMapAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateStoreBinStatus
{
    public function handle(StoreBin $bin, StoreBinStatus $status): StoreBin
    {
        return DB::transaction(function () use ($bin, $status): StoreBin {
            $zone = StoreZone::query()->whereKey($bin->store_zone_id)->first();

            if ($zone === null) {
                throw ValidationException::withMessages([
                    'store_zone_id' => __('zona_otra_company'),
                ]);
            }

            $zone = StoreMapAccess::sessionZone($zone);
            StoreMapAccess::sessionStore($zone->store()->firstOrFail());

            $bin = StoreBin::query()->whereKey($bin->id)->lockForUpdate()->firstOrFail();

            if (! $bin->status->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => __('transicion_estado_no_permitida'),
                ]);
            }

            if ($status === StoreBinStatus::Inactive && ! StockBalance::isZero(app(StockBalance::class)->binTotal($bin))) {
                throw ValidationException::withMessages([
                    'status' => __('celda_con_stock_no_desactivable'),
                ]);
            }

            $bin->forceFill(['status' => $status])->save();

            return $bin->refresh();
        });
    }
}
