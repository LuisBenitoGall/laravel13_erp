<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\WorksiteTariffAuthorization;
use App\Domains\Catalog\Enums\TariffStatus;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorksiteProviderTariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $worksite = WorksiteTariffAuthorization::findWorksite((int) $this->route('worksite'));

        return WorksiteTariffAuthorization::allowsManage($this->user(), $worksite);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $providerId = app(CurrentCompany::class)->id();

        return [
            'tariff_id' => [
                'required',
                'integer',
                Rule::exists('tariffs', 'id')
                    ->where('company_id', $providerId)
                    ->where('status', TariffStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
        ];
    }
}
