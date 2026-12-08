<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkDeleteProvinces
{
    public function __construct(private DeleteProvince $delete) {}

    /**
     * Todo o nada (D4): preflight con las reglas de `DeleteProvince` antes de borrar ninguna.
     * Solo provincias de ese país (ids ajenos se ignoran).
     *
     * @param  list<int>  $ids
     * @return int Number of soft deletes applied
     *
     * @throws ValidationException
     */
    public function handle(Country $country, array $ids): int
    {
        return (int) DB::transaction(function () use ($country, $ids): int {
            $provinces = $country->provinces()->whereKey($ids)->orderBy('name')->get();

            foreach ($provinces as $province) {
                try {
                    $this->delete->ensureDeletable($province);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'ids' => __('eliminacion_masiva_bloqueada', [
                            'name' => $province->name,
                            'reason' => collect($exception->errors())->flatten()->first(),
                        ]),
                    ]);
                }
            }

            foreach ($provinces as $province) {
                $this->delete->handle($province);
            }

            return $provinces->count();
        });
    }
}
