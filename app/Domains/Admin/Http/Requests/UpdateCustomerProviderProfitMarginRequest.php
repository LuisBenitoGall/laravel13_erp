<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Models\CustomerProvider;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomerProviderProfitMarginRequest extends FormRequest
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
            'is_default' => ['required', 'accepted'],
        ];
    }
}
