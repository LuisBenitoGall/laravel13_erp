<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use Illuminate\Foundation\Http\FormRequest;

/** Alta/vínculo de contacto en la contraparte tutelada (sin rol ni credenciales). */
class StoreCommercialLinkUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsManageUsers($this->user());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'surname' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
        ];
    }
}
