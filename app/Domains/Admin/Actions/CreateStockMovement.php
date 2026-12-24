<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\StockMovement;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateStockMovement
{
    /** @param  array<string, mixed>  $data */
    public function handle(array $data): StockMovement
    {
        return DB::transaction(function () use ($data): StockMovement {
            $data['acronym'] = strtoupper((string) ($data['acronym'] ?? ''));
            $data['status'] ??= StockMovementStatus::Active->value;

            try {
                return StockMovement::query()->create($data);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'acronym' => __('validation.unique', ['attribute' => 'acronym']),
                ]);
            }
        });
    }
}
