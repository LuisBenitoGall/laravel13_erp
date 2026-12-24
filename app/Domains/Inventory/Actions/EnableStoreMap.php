<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Support\StoreMapAccess;
use Illuminate\Support\Facades\DB;

class EnableStoreMap
{
    public function handle(Store $store): Store
    {
        return DB::transaction(function () use ($store): Store {
            $store = StoreMapAccess::sessionStore($store);

            Store::query()
                ->whereKey($store->id)
                ->lockForUpdate()
                ->first();

            $store->update(['has_map' => true]);

            return $store->refresh();
        });
    }
}
