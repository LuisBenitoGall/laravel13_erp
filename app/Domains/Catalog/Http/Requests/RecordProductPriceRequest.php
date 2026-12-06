<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class RecordProductPriceRequest extends FormRequest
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
        return [
            'reference_cost' => ['required', 'numeric', 'min:0', 'decimal:0,4'],
            'base_sale_price' => ['required', 'numeric', 'min:0', 'decimal:0,3'],
        ];
    }
}
