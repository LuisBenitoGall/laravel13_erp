<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Models\Tariff;
use App\Domains\Catalog\Models\TariffProductExclusion;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTariffProductExclusionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Tariff $tariff */
        $tariff = $this->route('tariff');

        return $this->user()?->can('create', [TariffProductExclusion::class, $tariff]) ?? false;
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
            'discount_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
