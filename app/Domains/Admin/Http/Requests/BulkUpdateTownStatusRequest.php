<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Province;
use App\Domains\Admin\Models\Town;
use App\Support\Table\TableRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** La autorización por fila (`update` vía TownPolicy) la hace el controller. */
class BulkUpdateTownStatusRequest extends FormRequest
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
                Rule::exists(Town::class, 'id')
                    ->where('province_id', $this->province()->id)
                    ->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::enum(GeographyStatus::class)],
        ];
    }

    private function province(): Province
    {
        /** @var Province $province */
        $province = $this->route('province');

        return $province;
    }
}
