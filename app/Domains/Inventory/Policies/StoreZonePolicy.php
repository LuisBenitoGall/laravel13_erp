<?php

namespace App\Domains\Inventory\Policies;

use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreZone;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Zonas de almacén: sin Functionality propia; delegan en `stores.update` del padre.
 */
class StoreZonePolicy
{
    public function viewAny(User $user, Store $store): bool
    {
        return Gate::forUser($user)->allows('update', $store);
    }

    public function create(User $user, Store $store): bool
    {
        return Gate::forUser($user)->allows('update', $store);
    }

    public function update(User $user, StoreZone $zone): bool
    {
        $store = $zone->store;

        return $store !== null
            && $zone->belongsToCurrentCompany()
            && Gate::forUser($user)->allows('update', $store);
    }
}
