<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alta o vínculo de un contacto (User) a una Company tutelada por la sesión, desde el
 * tab Usuarios del circuito comercial.
 *
 * Distinta de `CreateOrLinkCompanyUser`: la company destino es la tutelada (no la sesión)
 * y NO asigna roles ni permisos Spatie: el contacto no recibe acceso ERP por esta vía.
 */
class CreateOrLinkTutoredCompanyContact
{
    /**
     * @param  array{name: string, surname?: string|null, email: string, position?: string|null}  $data
     * @return array{user: User, flash_key: string}
     */
    public function handle(Company $tutored, array $data): array
    {
        abort_unless($tutored->isTutoredByCurrentCompany(), 403);

        return DB::transaction(function () use ($tutored, $data): array {
            $position = $this->nullableTrim($data['position'] ?? null);
            $existing = User::withTrashed()->where('email', $data['email'])->first();

            if ($existing !== null) {
                $this->linkExisting($tutored, $existing, $position);

                return ['user' => $existing, 'flash_key' => 'usuario_vinculado_empresa'];
            }

            $user = User::query()->create([
                'name' => $data['name'],
                'surname' => $this->nullableTrim($data['surname'] ?? null),
                'email' => $data['email'],
                'password' => null,
                'is_admin' => false,
                'is_public' => true,
                'status' => true,
            ]);

            $tutored->users()->attach($user->id, ['position' => $position]);

            return ['user' => $user, 'flash_key' => 'usuario_creado'];
        });
    }

    private function linkExisting(Company $tutored, User $existing, ?string $position): void
    {
        if ($existing->trashed()) {
            throw ValidationException::withMessages([
                'email' => __('usuario_email_conflicto_eliminado'),
            ]);
        }

        if ($existing->companies()->where('companies.id', $tutored->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => __('usuario_ya_vinculado_empresa'),
            ]);
        }

        $tutored->users()->attach($existing->id, ['position' => $position]);
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
