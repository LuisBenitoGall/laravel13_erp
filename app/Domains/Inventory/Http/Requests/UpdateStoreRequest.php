<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Domains\Admin\Enums\GeographyStatus;
use App\Domains\Admin\Models\Town;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Enums\StoreType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('store'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'address' => $this->filled('address') ? $this->input('address') : null,
            'cp' => $this->filled('cp') ? $this->input('cp') : null,
            'town_id' => $this->filled('town_id') ? $this->input('town_id') : null,
            'length_m' => $this->filled('length_m') ? $this->input('length_m') : null,
            'width_m' => $this->filled('width_m') ? $this->input('width_m') : null,
            'height_m' => $this->filled('height_m') ? $this->input('height_m') : null,
            'usable_volume' => $this->filled('usable_volume') ? $this->input('usable_volume') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(StoreType::class)],
            'status' => ['required', Rule::enum(StoreStatus::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'cp' => ['nullable', 'string', 'max:16'],
            'town_id' => [
                'nullable',
                'integer',
                Rule::exists(Town::class, 'id')
                    ->whereNull('deleted_at')
                    ->where('status', GeographyStatus::Active->value),
            ],
            'length_m' => ['nullable', 'numeric', 'gt:0'],
            'width_m' => ['nullable', 'numeric', 'gt:0'],
            'height_m' => ['nullable', 'numeric', 'gt:0'],
            'usable_volume' => ['nullable', 'numeric', 'gt:0'],
            'usable_volume_choice' => ['nullable', 'string', Rule::in(['recalculate', 'keep'])],
            'slug' => ['prohibited'],
            'featured' => ['prohibited'],
            'has_map' => ['prohibited'],
        ];
    }
}
