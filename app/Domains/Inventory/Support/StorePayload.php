<?php

namespace App\Domains\Inventory\Support;

/**
 * Normaliza payload de alta/edición de Store.
 */
final class StorePayload
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        foreach (['address', 'cp', 'town_id', 'length_m', 'width_m', 'height_m', 'usable_volume'] as $key) {
            if (array_key_exists($key, $data) && ($data[$key] === '' || $data[$key] === null)) {
                $data[$key] = null;
            }
        }

        unset($data['has_map']);

        return $data;
    }

    /**
     * Aplica D7 en alta.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyUsableOnCreate(array $data): array
    {
        $product = StoreUsableVolume::product(
            $data['length_m'] ?? null,
            $data['width_m'] ?? null,
            $data['height_m'] ?? null,
        );
        $usable = StoreUsableVolume::filled($data['usable_volume'] ?? null)
            ? StoreUsableVolume::normalize($data['usable_volume'])
            : null;

        if ($usable === null && $product !== null) {
            $data['usable_volume'] = $product;
            $data['usable_volume_manual'] = false;

            return $data;
        }

        if ($usable !== null && $product !== null && StoreUsableVolume::equals($usable, $product)) {
            $data['usable_volume'] = $product;
            $data['usable_volume_manual'] = false;

            return $data;
        }

        if ($usable !== null) {
            $data['usable_volume'] = $usable;
            $data['usable_volume_manual'] = true;

            return $data;
        }

        $data['usable_volume'] = null;
        $data['usable_volume_manual'] = false;

        return $data;
    }
}
