<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteCountry
{
    public function handle(Country $country): void
    {
        $this->ensureDeletable($country);

        DB::transaction(fn () => $country->delete());
    }

    /**
     * D7: se bloquea el borrado si hay provincias o tipos de IVA no eliminados (sin huérfanos silenciosos).
     *
     * @throws ValidationException
     */
    public function ensureDeletable(Country $country): void
    {
        if ($country->provinces()->exists()) {
            throw ValidationException::withMessages([
                'country' => __('pais_con_provincias'),
            ]);
        }

        if ($country->vatTypes()->exists()) {
            throw ValidationException::withMessages([
                'country' => __('pais_con_tipos_iva'),
            ]);
        }
    }
}
