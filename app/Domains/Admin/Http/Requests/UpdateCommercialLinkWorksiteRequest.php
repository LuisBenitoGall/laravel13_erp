<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommercialLinkWorksiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counterpart = CommercialLinkCounterpart::fromRequest($this);
        $user = $this->user();

        return $counterpart->allowsUpdate($user)
            && $counterpart->ownsOrTutorsCounterpart()
            && ($user?->can('worksites.update') ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'billing_center' => $this->boolean('billing_center'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'billing_center' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::enum(WorksiteStatus::class)],
        ];
    }
}
