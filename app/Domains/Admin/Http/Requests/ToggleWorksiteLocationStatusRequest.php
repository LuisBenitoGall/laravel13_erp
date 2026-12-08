<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\WorksiteLocationStatus;
use App\Domains\Admin\Models\WorksiteLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ToggleWorksiteLocationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var WorksiteLocation $location */
        $location = $this->route('location');

        return $this->user()?->can('update', $location) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(WorksiteLocationStatus::class)],
        ];
    }
}
