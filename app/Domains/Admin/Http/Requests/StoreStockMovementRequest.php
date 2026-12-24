<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\StockMovementSign;
use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Models\StockMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', StockMovement::class);
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status');
        $acronym = $this->input('acronym');

        $this->merge([
            'acronym' => is_string($acronym) ? strtoupper(trim($acronym)) : $acronym,
            'status' => is_string($status) && $status !== ''
                ? $status
                : StockMovementStatus::Active->value,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'acronym' => [
                'required', 'string', 'max:8',
                Rule::unique('stock_movements', 'acronym')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sign' => ['required', Rule::enum(StockMovementSign::class)],
            'status' => ['required', Rule::enum(StockMovementStatus::class)],
        ];
    }
}
