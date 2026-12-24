<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreMapAccess;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateStoreBin
{
    /** @param  array<string, mixed>  $data */
    public function handle(StoreZone $zone, array $data): StoreBin
    {
        return DB::transaction(function () use ($zone, $data): StoreBin {
            $zone = StoreMapAccess::sessionZone($zone);
            $store = StoreMapAccess::sessionStore($zone->store()->firstOrFail());
            StoreMapAccess::assertHasMap($store);

            Store::query()
                ->whereKey($store->id)
                ->lockForUpdate()
                ->first();

            $validated = Validator::make($data, [
                'segments' => ['required', 'array'],
            ])->validate();

            $template = StoreMapTemplate::assertValid($zone->template);
            $code = StoreMapTemplate::composeBinCode(
                StoreMapTemplate::normalizeCode($zone->code),
                $template,
                $validated['segments'],
            );
            StoreMapTemplate::assertBinCode($code, StoreMapTemplate::normalizeCode($zone->code), $template);

            $duplicate = StoreBin::withTrashed()
                ->where('store_id', $store->id)
                ->where('code', $code)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'code' => __('hueco_codigo_duplicado'),
                ]);
            }

            try {
                $bin = new StoreBin([
                    'store_id' => $store->id,
                    'store_zone_id' => $zone->id,
                    'code' => $code,
                    'status' => StoreBinStatus::Active,
                ]);
                $bin->company_id = $store->company_id;
                $bin->save();

                return $bin;
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'code' => __('hueco_codigo_duplicado'),
                ]);
            }
        });
    }
}
