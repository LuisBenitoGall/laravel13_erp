<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Catalog\Enums\TariffStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerProviderTariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CustomerProvider $customerProvider */
        $customerProvider = $this->route('customerProvider');

        return $this->user()?->can('update', $customerProvider) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var CustomerProvider $customerProvider */
        $customerProvider = $this->route('customerProvider');

        return [
            'tariff_id' => [
                'required',
                'integer',
                Rule::exists('tariffs', 'id')
                    ->where('company_id', $customerProvider->provider_id)
                    ->where('status', TariffStatus::Active->value)
                    ->whereNull('deleted_at'),
            ],
        ];
    }
}
