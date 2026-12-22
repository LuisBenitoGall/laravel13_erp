<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkStoreFeatured
{
    public function handle(Store $store, bool $featured): Store
    {
        return DB::transaction(function () use ($store, $featured): Store {
            if (! $featured) {
                $store->forceFill(['featured' => false])->save();

                return $store->refresh();
            }

            if ($store->status !== StoreStatus::Active) {
                throw ValidationException::withMessages([
                    'featured' => __('featured_requiere_activo'),
                ]);
            }

            Store::query()
                ->where('type', $store->type)
                ->lockForUpdate()
                ->get();

            Store::query()
                ->where('type', $store->type)
                ->where('featured', true)
                ->whereKeyNot($store->id)
                ->update(['featured' => false]);

            $store->forceFill(['featured' => true])->save();

            return $store->refresh();
        });
    }
}
