<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Models\ProfitMargin;
use App\Domains\Catalog\Models\ProfitMarginProductExclusion;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfitMarginProductExclusionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ProfitMargin $profitMargin */
        $profitMargin = $this->route('profit_margin');

        return $this->user()?->can('create', [ProfitMarginProductExclusion::class, $profitMargin]) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at'),
            ],
            'margin_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
