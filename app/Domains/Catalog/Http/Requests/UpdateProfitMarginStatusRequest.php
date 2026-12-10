<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Enums\ProfitMarginStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfitMarginStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('profit_margin'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ProfitMarginStatus::class)],
        ];
    }
}
