<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Worksite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorksiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Worksite $worksite */
        $worksite = $this->route('worksite');

        return $this->user()?->can('update', $worksite) ?? false;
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
