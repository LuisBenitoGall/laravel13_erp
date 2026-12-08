<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Country;
use App\Support\Table\TableRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** La autorización por fila (`update` vía CountryPolicy) la hace el controller. */
class BulkUpdateCountryStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.TableRequest::EXPORT_MAX_ROWS],
            'ids.*' => [
                'integer',
                'distinct',
                Rule::exists(Country::class, 'id')->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::enum(GeographyStatus::class)],
        ];
    }
}
