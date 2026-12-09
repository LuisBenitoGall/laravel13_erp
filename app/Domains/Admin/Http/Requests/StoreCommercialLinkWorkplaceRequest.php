<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorkplaceStatus;
use App\Domains\Admin\Models\Town;
use App\Domains\Admin\Support\CommercialLinkCounterpart;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommercialLinkWorkplaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $counterpart = CommercialLinkCounterpart::fromRequest($this);
        $user = $this->user();

        return $counterpart->allowsUpdate($user)
            && $counterpart->ownsOrTutorsCounterpart()
            && ($user?->can('workplaces.create') ?? false);
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status');

        $this->merge([
            'status' => is_string($status) && $status !== ''
                ? $status
                : WorkplaceStatus::Active->value,
            'featured' => $this->boolean('featured'),
            'address' => $this->filled('address') ? $this->input('address') : null,
            'cp' => $this->filled('cp') ? $this->input('cp') : null,
            'town_id' => $this->filled('town_id') ? $this->input('town_id') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'cp' => ['nullable', 'string', 'max:16'],
            'town_id' => [
                'nullable',
                'integer',
                Rule::exists(Town::class, 'id')->whereNull('deleted_at'),
            ],
            'featured' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::enum(WorkplaceStatus::class)],
        ];
    }
}
