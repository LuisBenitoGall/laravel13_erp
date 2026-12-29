<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Inventory\Models\Lot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateLot
{
    /**
     * @param  array{product_id: int, code: string, company_id?: int}  $data
     */
    public function handle(array $data, bool $systemBootstrap = false): Lot
    {
        return DB::transaction(function () use ($data, $systemBootstrap): Lot {
            $code = trim((string) $data['code']);

            if ($code === Lot::STARTUP_CODE && ! $systemBootstrap) {
                throw ValidationException::withMessages([
                    'code' => __('kardex_lote_codigo_reservado'),
                ]);
            }

            $payload = [
                'product_id' => $data['product_id'],
                'code' => $code,
            ];

            if (isset($data['company_id'])) {
                $lot = new Lot($payload);
                $lot->company_id = $data['company_id'];
                $lot->save();

                return $lot;
            }

            return Lot::query()->create($payload);
        });
    }
}
