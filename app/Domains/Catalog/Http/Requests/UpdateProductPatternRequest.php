<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Admin\Enums\NumberingPatternStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductPatternRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('productPattern'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(NumberingPatternStatus::class)],
            'is_default' => ['sometimes', 'boolean'],
            'segments' => ['prohibited'],
            'slug' => ['prohibited'],
            'doc_type' => ['prohibited'],
            'yearly_reset' => ['prohibited'],
        ];
    }
}
