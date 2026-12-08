<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Models\Country;
use App\Domains\Admin\Models\Province;
use App\Support\Table\TableRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** La autorización por fila (`delete` vía ProvincePolicy) la hace el controller. */
class BulkDeleteProvincesRequest extends FormRequest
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
                Rule::exists(Province::class, 'id')
                    ->where('country_id', $this->country()->id)
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    private function country(): Country
    {
        /** @var Country $country */
        $country = $this->route('country');

        return $country;
    }
}
