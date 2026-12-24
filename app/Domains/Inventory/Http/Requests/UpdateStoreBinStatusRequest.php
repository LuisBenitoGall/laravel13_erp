<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Domains\Inventory\Enums\StoreBinStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreBinStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('bin')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StoreBinStatus::class)],
        ];
    }
}
