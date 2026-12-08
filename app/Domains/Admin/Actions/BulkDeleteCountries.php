<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkDeleteCountries
{
    public function __construct(private DeleteCountry $delete) {}

    /**
     * Todo o nada (D4): preflight con las reglas de `DeleteCountry` antes de borrar ninguno.
     *
     * @param  list<int>  $ids
     * @return int Number of soft deletes applied
     *
     * @throws ValidationException
     */
    public function handle(array $ids): int
    {
        return (int) DB::transaction(function () use ($ids): int {
            $countries = Country::query()->whereKey($ids)->orderBy('name')->get();

            foreach ($countries as $country) {
                try {
                    $this->delete->ensureDeletable($country);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'ids' => __('eliminacion_masiva_bloqueada', [
                            'name' => $country->name,
                            'reason' => collect($exception->errors())->flatten()->first(),
                        ]),
                    ]);
                }
            }

            foreach ($countries as $country) {
                $this->delete->handle($country);
            }

            return $countries->count();
        });
    }
}
