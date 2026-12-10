<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\TariffStatus;
use App\Domains\Catalog\Models\Tariff;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateTariffStatus
{
    public function handle(Tariff $tariff, TariffStatus $status): Tariff
    {
        return DB::transaction(function () use ($tariff, $status): Tariff {
            if (! $tariff->status->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => __('transicion_estado_no_permitida'),
                ]);
            }

            $tariff->forceFill(['status' => $status])->save();

            return $tariff->refresh();
        });
    }
}
