<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateStoreStatus
{
    public function handle(Store $store, StoreStatus $status): Store
    {
        return DB::transaction(function () use ($store, $status): Store {
            if (! $store->status->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => __('transicion_estado_no_permitida'),
                ]);
            }

            $payload = ['status' => $status];

            if ($status === StoreStatus::Inactive) {
                $payload['featured'] = false;
            }

            $store->forceFill($payload)->save();

            return $store->refresh();
        });
    }
}
