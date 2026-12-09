<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Edición mínima (modal) de un contacto de una Company tutelada por la sesión:
 * nombre/apellidos del User y cargo (`user_companies.position`). El email no se edita aquí.
 */
class UpdateTutoredCompanyContact
{
    /**
     * @param  array{name: string, surname?: string|null, position?: string|null}  $data
     */
    public function handle(Company $tutored, User $contact, array $data): User
    {
        abort_unless($tutored->isTutoredByCurrentCompany(), 403);

        if (! $contact->companies()->where('companies.id', $tutored->id)->exists()) {
            throw ValidationException::withMessages([
                'user' => __('usuario_no_vinculado_empresa'),
            ]);
        }

        return DB::transaction(function () use ($tutored, $contact, $data): User {
            $contact->forceFill([
                'name' => $data['name'],
                'surname' => $this->nullableTrim($data['surname'] ?? null),
            ])->save();

            $tutored->users()->updateExistingPivot($contact->id, [
                'position' => $this->nullableTrim($data['position'] ?? null),
            ]);

            return $contact->refresh();
        });
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
