<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Enums\StoreType;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Support\StorePayload;
use App\Domains\Inventory\Support\StoreUsableVolume;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateStore
{
    /** @param  array<string, mixed>  $data */
    public function handle(Store $store, array $data): Store
    {
        return DB::transaction(function () use ($store, $data): Store {
            $data = StorePayload::normalize($data);
            $choice = $data['usable_volume_choice'] ?? null;
            unset($data['slug'], $data['featured'], $data['usable_volume_choice'], $data['has_map']);

            $nextType = StoreType::from((string) $data['type']);
            if ($store->featured && $nextType !== $store->type) {
                throw ValidationException::withMessages([
                    'type' => __('tipo_no_editable_featured'),
                ]);
            }

            $nextStatus = StoreStatus::from((string) $data['status']);
            if (! $store->status->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'status' => __('transicion_estado_no_permitida'),
                ]);
            }

            $measureChanged = StoreUsableVolume::measuresChanged($store->length_m, $data['length_m'] ?? null)
                || StoreUsableVolume::measuresChanged($store->width_m, $data['width_m'] ?? null)
                || StoreUsableVolume::measuresChanged($store->height_m, $data['height_m'] ?? null);

            $incomingUsable = StoreUsableVolume::filled($data['usable_volume'] ?? null)
                ? StoreUsableVolume::normalize($data['usable_volume'])
                : null;
            $persistedUsable = StoreUsableVolume::filled($store->usable_volume)
                ? StoreUsableVolume::normalize($store->usable_volume)
                : null;

            $product = StoreUsableVolume::product(
                $data['length_m'] ?? null,
                $data['width_m'] ?? null,
                $data['height_m'] ?? null,
            );

            if ($store->usable_volume_manual && $measureChanged) {
                if (! in_array($choice, ['recalculate', 'keep'], true)) {
                    throw ValidationException::withMessages([
                        'usable_volume_choice' => __('usable_volume_choice_required'),
                    ]);
                }

                if ($choice === 'recalculate') {
                    if ($product === null) {
                        throw ValidationException::withMessages([
                            'usable_volume_choice' => __('usable_recalculate_requires_measures'),
                        ]);
                    }

                    $data['usable_volume'] = $product;
                    $data['usable_volume_manual'] = false;
                } else {
                    $usable = $incomingUsable ?? $persistedUsable;
                    $data['usable_volume'] = $usable;
                    $data['usable_volume_manual'] = $usable !== null;
                }
            } elseif ($incomingUsable !== null && ($persistedUsable === null || ! StoreUsableVolume::equals($incomingUsable, $persistedUsable))) {
                if ($product !== null && StoreUsableVolume::equals($incomingUsable, $product)) {
                    $data['usable_volume'] = $product;
                    $data['usable_volume_manual'] = false;
                } else {
                    $data['usable_volume'] = $incomingUsable;
                    $data['usable_volume_manual'] = true;
                }
            } elseif ($incomingUsable === null && $product !== null && ! $store->usable_volume_manual) {
                $data['usable_volume'] = $product;
                $data['usable_volume_manual'] = false;
            } elseif (! $store->usable_volume_manual && $measureChanged && $product !== null) {
                $data['usable_volume'] = $product;
                $data['usable_volume_manual'] = false;
            } else {
                $data['usable_volume'] = $incomingUsable ?? $persistedUsable;
                $data['usable_volume_manual'] = (bool) $store->usable_volume_manual && $data['usable_volume'] !== null;
            }

            if ($nextStatus === StoreStatus::Inactive) {
                $data['featured'] = false;
            }

            $store->update($data);

            return $store->refresh();
        });
    }
}
