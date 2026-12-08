<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\Worksite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorksiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Worksite::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status');

        $this->merge([
            'status' => is_string($status) && $status !== ''
                ? $status
                : WorksiteStatus::Active->value,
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
