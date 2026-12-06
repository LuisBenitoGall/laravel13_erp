<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCustomerProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CustomerProvider $customerProvider */
        $customerProvider = $this->route('customerProvider');

        return $this->user()?->can('update', $customerProvider) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'discount_rates' => $this->input('discount_rates', []),
            'margin_rate' => $this->filled('margin_rate') ? $this->input('margin_rate') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pricing_mode' => ['required', Rule::enum(CustomerPricingMode::class)],
            'discount_rates' => ['nullable', 'array'],
            'discount_rates.*' => ['numeric', 'min:0', 'max:100'],
            'margin_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $mode = CustomerPricingMode::from((string) $this->input('pricing_mode'));

            if ($mode === CustomerPricingMode::Discount) {
                $rates = $this->input('discount_rates');
                if (! is_array($rates) || $rates === []) {
                    $v->errors()->add('discount_rates', __('cliente_descuentos_obligatorios'));
                }
            }

            if ($mode === CustomerPricingMode::Margin) {
                $margin = $this->input('margin_rate');
                if ($margin === null || $margin === '') {
                    $v->errors()->add('margin_rate', __('cliente_margen_obligatorio'));
                }
            }
        });
    }
}
