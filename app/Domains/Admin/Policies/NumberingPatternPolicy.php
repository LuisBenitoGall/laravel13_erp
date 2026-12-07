<?php

namespace App\Domains\Admin\Policies;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Models\NumberingPattern;
use App\Models\User;

/**
 * Permisos por doc_type: cada tipo se gobierna por su Functionality
 * (`product` → `product-patterns.*`). Perímetro: company de sesión.
 */
class NumberingPatternPolicy
{
    public function viewAny(User $user, NumberingDocType $docType = NumberingDocType::Product): bool
    {
        return $user->can($docType->functionalitySlug().'.view');
    }

    public function view(User $user, NumberingPattern $pattern): bool
    {
        return $this->allows($user, $pattern, 'viewAny');
    }

    public function create(User $user, NumberingDocType $docType = NumberingDocType::Product): bool
    {
        return $user->can($docType->functionalitySlug().'.create');
    }

    public function update(User $user, NumberingPattern $pattern): bool
    {
        return $this->allows($user, $pattern, 'update');
    }

    public function delete(User $user, NumberingPattern $pattern): bool
    {
        return $this->allows($user, $pattern, 'delete');
    }

    private function allows(User $user, NumberingPattern $pattern, string $ability): bool
    {
        return $user->can($pattern->doc_type->functionalitySlug().'.'.$ability)
            && $pattern->belongsToCurrentCompany();
    }
}
