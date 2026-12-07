<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CustomerPricingMode;
use App\Domains\Admin\Enums\WorksiteStatus;
use App\Domains\Admin\Models\CustomerProvider;
use App\Domains\Admin\Models\Worksite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreWorksiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Worksite::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'status' => $this->filled('status')
                ? $this->input('status')
                : WorksiteStatus::Active->value,
            'discount_rates' => $this->input('discount_rates', []),
            'margin_rate' => $this->filled('margin_rate') ? $this->input('margin_rate') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(WorksiteStatus::class)],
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

            /** @var CustomerProvider $customerProvider */
            $customerProvider = $this->route('customerProvider');
            $mode = $customerProvider->pricing_mode;

            if ($mode === CustomerPricingMode::Discount) {
                $rates = $this->input('discount_rates');
                if (is_array($rates) && $rates !== []) {
                    foreach ($rates as $rate) {
                        if ($rate === null || $rate === '') {
                            $v->errors()->add('discount_rates', __('obra_descuento_invalido'));

                            break;
                        }
                    }
                }
            }

            if ($mode === CustomerPricingMode::None) {
                // Overrides ignored; NormalizeWorksitePricing clears them.
            }
        });
    }
}
