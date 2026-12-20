<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfitMarginProductExclusionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ProfitMarginProductExclusion $exclusion */
        $exclusion = $this->route('profitMarginProductExclusion');

        return $this->user()?->can('update', $exclusion) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'margin_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'product_id' => ['prohibited'],
        ];
    }
}
