<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Enums\TariffStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTariffStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tariff'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TariffStatus::class)],
        ];
    }
}
