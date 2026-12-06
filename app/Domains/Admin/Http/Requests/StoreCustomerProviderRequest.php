<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Models\Company;
use App\Domains\Admin\Models\CustomerProvider;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCustomerProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CustomerProvider::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $mode = $this->input('pricing_mode');

        $this->merge([
            'pricing_mode' => is_string($mode) && $mode !== ''
                ? $mode
                : CustomerPricingMode::None->value,
            'discount_rates' => $this->input('discount_rates', []),
            'margin_rate' => $this->filled('margin_rate') ? $this->input('margin_rate') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists(Company::class, 'id')
                    ->where('status', CompanyStatus::Active->value)
                    ->whereNull('deleted_at'),
                Rule::unique('customer_providers', 'customer_id')
                    ->where(fn ($query) => $query
                        ->where('provider_id', $companyId)
                        ->whereNull('deleted_at')),
            ],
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
            $sessionId = app(CurrentCompany::class)->id();
            $customerId = (int) $this->input('customer_id');

            if ($sessionId !== null && $customerId === $sessionId) {
                $v->errors()->add('customer_id', __('cliente_no_puede_ser_empresa_sesion'));
            }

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
