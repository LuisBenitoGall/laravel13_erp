<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\PhoneType;
use App\Domains\Admin\Http\Requests\Concerns\AuthorizesCommercialLinkContactManage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommercialLinkUserPhoneRequest extends FormRequest
{
    use AuthorizesCommercialLinkContactManage;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $owner = $this->contactUser();
        $phoneId = (int) $this->route('phone');

        return [
            'e164' => [
                'required',
                'string',
                'max:30',
                Rule::unique('phones', 'e164')
                    ->ignore($phoneId)
                    ->where(fn ($query) => $query
                        ->where('phoneable_type', $owner->getMorphClass())
                        ->where('phoneable_id', $owner->id)
                        ->whereNull('deleted_at')),
            ],
            'ext' => ['nullable', 'string', 'max:10'],
            'type' => ['required', Rule::enum(PhoneType::class)],
            'label' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
            'is_whatsapp' => ['sometimes', 'boolean'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'e164.unique' => __('telefono_e164_duplicado'),
        ];
    }
}
