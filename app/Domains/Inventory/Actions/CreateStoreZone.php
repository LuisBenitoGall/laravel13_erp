<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreZone;
use App\Domains\Inventory\Support\StoreMapAccess;
use App\Domains\Inventory\Support\StoreMapTemplate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateStoreZone
{
    /** @param  array<string, mixed>  $data */
    public function handle(Store $store, array $data): StoreZone
    {
        return DB::transaction(function () use ($store, $data): StoreZone {
            $store = StoreMapAccess::sessionStore($store);
            StoreMapAccess::assertHasMap($store);

            Store::query()
                ->whereKey($store->id)
                ->lockForUpdate()
                ->first();

            $validated = Validator::make($data, [
                'code' => ['required', 'string'],
                'name' => ['required', 'string', 'max:255'],
                'template' => ['required', 'array'],
            ])->validate();

            $code = StoreMapTemplate::normalizeCode((string) $validated['code']);
            StoreMapTemplate::assertZoneCode($code);
            $template = StoreMapTemplate::assertValid($validated['template']);

            $duplicate = StoreZone::withTrashed()
                ->where('store_id', $store->id)
                ->where('code', $code)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'code' => __('zona_codigo_duplicado'),
                ]);
            }

            try {
                $zone = new StoreZone([
                    'store_id' => $store->id,
                    'code' => $code,
                    'name' => $validated['name'],
                    'template' => $template,
                ]);
                $zone->company_id = $store->company_id;
                $zone->save();

                return $zone;
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'code' => __('zona_codigo_duplicado'),
                ]);
            }
        });
    }
}
