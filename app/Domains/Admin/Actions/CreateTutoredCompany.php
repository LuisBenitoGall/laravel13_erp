<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Models\Company;
use App\Support\Strings\UniqueSlug;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alta mínima de una Company tutelada desde el circuito comercial (cliente/proveedor).
 *
 * Distinta de `CreateCompany`: NO crea `company_accounts`, roles tenant, `user_companies`
 * ni autoriza módulos. La tutela se ancla en `tutored_by_company_id` (≠ `parent_id`).
 */
class CreateTutoredCompany
{
    /**
     * @param  array{name: string, tradename?: string|null, nif: string}  $data
     */
    public function handle(array $data, Company $tutor): Company
    {
        return DB::transaction(function () use ($data, $tutor): Company {
            $nif = mb_strtoupper(trim($data['nif']));

            if (Company::query()->where('nif', $nif)->exists()) {
                throw ValidationException::withMessages([
                    'nif' => __('empresa_nif_duplicada'),
                ]);
            }

            $name = trim($data['name']);
            $tradename = isset($data['tradename']) && trim((string) $data['tradename']) !== ''
                ? trim((string) $data['tradename'])
                : null;

            return Company::query()->create([
                'name' => $name,
                'slug' => UniqueSlug::from(
                    $name,
                    fn (string $slug): bool => Company::withTrashed()->where('slug', $slug)->exists(),
                ),
                'tradename' => $tradename,
                'nif' => $nif,
                'status' => CompanyStatus::Active,
                'tutored_by_company_id' => $tutor->id,
            ]);
        });
    }
}
