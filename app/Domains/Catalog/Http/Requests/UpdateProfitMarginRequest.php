<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Enums\ProfitMarginStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfitMarginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('profit_margin'));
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
