<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Enums\ProfitMarginStatus;
use App\Domains\Catalog\Models\ProfitMargin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfitMarginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ProfitMargin::class);
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status');

        $this->merge([
            'status' => is_string($status) && $status !== ''
                ? $status
                : ProfitMarginStatus::Active->value,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'margin_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::enum(ProfitMarginStatus::class)],
            'slug' => ['prohibited'],
        ];
    }
}
