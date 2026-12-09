<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Support\CommercialLinkCounterpart;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommercialLinkWorksiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return CommercialLinkCounterpart::fromRequest($this)->allowsCreateWorksites($this->user());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'billing_center' => $this->boolean('billing_center'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'billing_center' => ['sometimes', 'boolean'],
            // Status se fuerza Active en la Action/Controller del tab; no aceptar Inactive.
            'status' => ['prohibited'],
        ];
    }
}
