<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateProfitMarginStatus
{
    public function handle(ProfitMargin $profitMargin, ProfitMarginStatus $status): ProfitMargin
    {
        return DB::transaction(function () use ($profitMargin, $status): ProfitMargin {
            if (! $profitMargin->status->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => __('transicion_estado_no_permitida'),
                ]);
            }

            $profitMargin->forceFill(['status' => $status])->save();

            return $profitMargin->refresh();
        });
    }
}
