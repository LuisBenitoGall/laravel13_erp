<?php

namespace App\Domains\Inventory\Support;

use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreZone;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Validation\ValidationException;

/**
 * Tenant y opt-in del mapa: solo almacén de la company de sesión.
 */
final class StoreMapAccess
{
    public static function sessionStore(Store $store): Store
    {
        $companyId = app(CurrentCompany::class)->id();
        $fresh = Store::query()->whereKey($store->id)->first();

        if ($companyId === null || $fresh === null || (int) $fresh->company_id !== $companyId) {
            throw ValidationException::withMessages([
                'store_id' => __('almacen_otra_company'),
            ]);
        }

        return $fresh;
    }

    public static function sessionZone(StoreZone $zone): StoreZone
    {
        $companyId = app(CurrentCompany::class)->id();
        $fresh = StoreZone::query()->whereKey($zone->id)->first();

        if ($companyId === null || $fresh === null || (int) $fresh->company_id !== $companyId) {
            throw ValidationException::withMessages([
                'store_zone_id' => __('zona_otra_company'),
            ]);
        }

        return $fresh;
    }

    public static function assertHasMap(Store $store): void
    {
        if (! $store->has_map) {
            throw ValidationException::withMessages([
                'has_map' => __('almacen_mapa_requerido'),
            ]);
        }
    }
}
