<?php

namespace App\Domains\Inventory\Policies;

use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Models\StoreZone;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Huecos de almacén: sin Functionality propia; delegan en `stores.update` del padre.
 */
class StoreBinPolicy
{
    public function viewAny(User $user, StoreZone $zone): bool
    {
        $store = $zone->store;

        return $store !== null
            && $zone->belongsToCurrentCompany()
            && Gate::forUser($user)->allows('update', $store);
    }

    public function create(User $user, StoreZone $zone): bool
    {
        return $this->viewAny($user, $zone);
    }

    public function update(User $user, StoreBin $bin): bool
    {
        $zone = $bin->zone;
        $store = $bin->store;

        return $zone !== null
            && $store !== null
            && $bin->belongsToCurrentCompany()
            && (int) $bin->store_zone_id === (int) $zone->id
            && Gate::forUser($user)->allows('update', $store);
    }
}
