<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\Worksite;
use App\Domains\Admin\Models\WorksiteLocation;
use App\Support\Table\TableRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkUpdateWorksiteLocationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->worksite()) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.TableRequest::EXPORT_MAX_ROWS],
            'ids.*' => [
                'integer',
                'distinct',
                Rule::exists(WorksiteLocation::class, 'id')
                    ->where('worksite_id', $this->worksite()->id)
                    ->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::enum(WorksiteLocationStatus::class)],
        ];
    }

    private function worksite(): Worksite
    {
        /** @var Worksite $worksite */
        $worksite = $this->route('worksite');

        return $worksite;
    }
}
