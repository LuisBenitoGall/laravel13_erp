<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerProviderRequest extends FormRequest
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
        return [
            'pricing_mode' => ['required', Rule::enum(CustomerPricingMode::class)],
            'margin_rate' => ['prohibited'],
            'discount_rates' => ['prohibited'],
        ];
    }
}
