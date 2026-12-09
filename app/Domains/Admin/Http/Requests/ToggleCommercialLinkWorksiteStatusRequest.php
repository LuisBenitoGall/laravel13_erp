<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ToggleCommercialLinkWorksiteStatusRequest extends FormRequest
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
        return [
            'status' => ['sometimes', 'nullable', Rule::enum(WorksiteStatus::class)],
        ];
    }
}
