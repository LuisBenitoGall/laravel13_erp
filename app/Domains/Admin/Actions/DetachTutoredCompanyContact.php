<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Quita el vínculo `user_companies` de un contacto con la Company tutelada por la sesión.
 * El User no se borra.
 */
class DetachTutoredCompanyContact
{
    public function handle(Company $tutored, User $contact): void
    {
        abort_unless($tutored->isTutoredByCurrentCompany(), 403);

        if (! $contact->companies()->where('companies.id', $tutored->id)->exists()) {
            throw ValidationException::withMessages([
                'user' => __('usuario_no_vinculado_empresa'),
            ]);
        }

        DB::transaction(function () use ($tutored, $contact): void {
            $tutored->users()->detach($contact->id);
        });
    }
}
