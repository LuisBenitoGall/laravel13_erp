<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Http\Requests\Concerns\AuthorizesCommercialLinkContactManage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommercialLinkUserEmailRequest extends FormRequest
{
    use AuthorizesCommercialLinkContactManage;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $principal = $this->contactUser()->email;

        return [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('user_emails', 'email'),
                Rule::notIn($principal !== null && $principal !== '' ? [$principal] : []),
            ],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => __('email_adicional_duplicado'),
            'email.not_in' => __('email_adicional_igual_principal'),
        ];
    }
}
