<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use App\Support\Table\TableRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkUpdateCommercialLinkWorksiteLocationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counterpart = CommercialLinkCounterpart::fromRequest($this);
        $user = $this->user();

        return $counterpart->allowsUpdate($user)
            && $counterpart->ownsOrTutorsCounterpart()
            && ($user?->can('worksites.update') ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $worksiteId = (int) $this->route('worksite');
        $companyId = CommercialLinkCounterpart::fromRequest($this)->company->id;

        // Tabla cruda: evita BelongsToCompany (locations de tutelada ≠ sesión).
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.TableRequest::EXPORT_MAX_ROWS],
            'ids.*' => [
                'integer',
                'distinct',
                Rule::exists('worksite_locations', 'id')
                    ->where('worksite_id', $worksiteId)
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::enum(WorksiteLocationStatus::class)],
        ];
    }
}
