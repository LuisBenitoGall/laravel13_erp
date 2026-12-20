<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Models\Product;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductPremiumRatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product $product */
        $product = $this->route('product');

        return $this->user()?->can('update', $product) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'tariffs' => ['present', 'array'],
            'tariffs.*.tariff_id' => [
                'required',
                'integer',
                Rule::exists('tariffs', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at'),
            ],
            'tariffs.*.discount_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'profit_margins' => ['present', 'array'],
            'profit_margins.*.profit_margin_id' => [
                'required',
                'integer',
                Rule::exists('profit_margins', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at'),
            ],
            'profit_margins.*.margin_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
