<?php

namespace App\Domains\Inventory\Http\Requests;

use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Support\LotCode;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lot::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => LotCode::normalize($this->input('code')),
            ]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists(Product::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('stock_management', true)
                    ->where('batch_management', true)
                    ->whereNull('deleted_at'),
            ],
            'code' => ['required', 'string', 'regex:'.LotCode::PATTERN],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $code = LotCode::normalize($this->input('code'));

            if (LotCode::isReserved($code)) {
                $validator->errors()->add('code', __('kardex_lote_codigo_reservado'));

                return;
            }

            $companyId = app(CurrentCompany::class)->id();
            $live = Lot::query()
                ->where('product_id', $this->integer('product_id'))
                ->where('company_id', $companyId)
                ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])
                ->exists();

            if ($live) {
                $validator->errors()->add('code', __('kardex_lote_duplicado'));
            }
        });
    }
}
