<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\Town;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommercialLinkWorksiteLocationRequest extends FormRequest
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
            'featured' => $this->boolean('featured'),
            'cp' => $this->filled('cp') ? $this->input('cp') : null,
            'town_id' => $this->filled('town_id') ? $this->input('town_id') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'address' => ['required', 'string', 'max:255'],
            'cp' => ['nullable', 'string', 'max:16'],
            'town_id' => [
                'nullable',
                'integer',
                Rule::exists(Town::class, 'id')->whereNull('deleted_at'),
            ],
            'featured' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::enum(WorksiteLocationStatus::class)],
        ];
    }
}
