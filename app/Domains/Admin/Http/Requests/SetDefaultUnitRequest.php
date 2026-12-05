<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\UnitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetDefaultUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('units.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unit_id' => [
                'required',
                'integer',
                Rule::exists('units', 'id')
                    ->whereNull('deleted_at')
                    ->where('status', UnitStatus::Active->value),
            ],
        ];
    }
}
