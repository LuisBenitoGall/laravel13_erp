<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Enums\TariffStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tariff'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discount_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::enum(TariffStatus::class)],
            'slug' => ['prohibited'],
        ];
    }
}
