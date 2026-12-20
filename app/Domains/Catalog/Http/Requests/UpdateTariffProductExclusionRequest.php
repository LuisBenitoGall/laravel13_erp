<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Models\TariffProductExclusion;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTariffProductExclusionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var TariffProductExclusion $exclusion */
        $exclusion = $this->route('tariffProductExclusion');

        return $this->user()?->can('update', $exclusion) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'discount_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'product_id' => ['prohibited'],
        ];
    }
}
