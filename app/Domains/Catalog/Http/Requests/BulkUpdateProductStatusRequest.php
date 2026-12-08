<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Catalog\Enums\ProductStatus;
use App\Support\Table\TableRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkUpdateProductStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.TableRequest::EXPORT_MAX_ROWS],
            'ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
        ];
    }
}
