<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('family_id') && ($this->input('family_id') === '' || $this->input('family_id') === null)) {
            $this->merge(['family_id' => null]);
        }

        if ($this->exists('numbering_pattern_id') && $this->input('numbering_pattern_id') === '') {
            $this->merge(['numbering_pattern_id' => null]);
        }

        if ($this->exists('category_ids')) {
            $raw = $this->input('category_ids');
            $list = is_array($raw) ? $raw : [];
            $this->merge([
                'category_ids' => array_values(array_map('intval', $list)),
            ]);
        }

        if ($this->exists('tag_ids')) {
            $raw = $this->input('tag_ids');
            $list = is_array($raw) ? $raw : [];
            $this->merge([
                'tag_ids' => array_values(array_map('intval', $list)),
            ]);
        }

        if ($this->exists('stock_management')) {
            $this->merge(['stock_management' => $this->boolean('stock_management')]);
        }

        if ($this->exists('batch_management')) {
            $this->merge(['batch_management' => $this->boolean('batch_management')]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'type' => ['prohibited'],
            'ref' => ['prohibited'],
            'manual_ref' => ['sometimes', 'nullable', 'string', 'max:255'],
            'numbering_pattern_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('numbering_patterns', 'id')->where(function ($query) use ($companyId): void {
                    $query->where('company_id', $companyId)
                        ->where('doc_type', NumberingDocType::Product->value)
                        ->where('status', NumberingPatternStatus::Active->value)
                        ->whereNull('deleted_at');
                }),
            ],
            'family_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('families', 'id')->where(function ($query) use ($companyId): void {
                    $query->where('company_id', $companyId)->whereNull('deleted_at');
                }),
            ],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => [
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) use ($companyId): void {
                    $query->where('company_id', $companyId)->whereNull('deleted_at');
                }),
            ],
            'tag_ids' => ['sometimes', 'array'],
            'tag_ids.*' => [
                'integer',
                Rule::exists('tags', 'id')->where(function ($query) use ($companyId): void {
                    $query->where('company_id', $companyId)->whereNull('deleted_at');
                }),
            ],
            'stock_management' => ['sometimes', 'boolean'],
            'batch_management' => ['sometimes', 'boolean'],
        ];
    }
}
