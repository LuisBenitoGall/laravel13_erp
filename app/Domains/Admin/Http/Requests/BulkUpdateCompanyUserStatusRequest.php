<?php

namespace App\Domains\Admin\Http\Requests;

use App\Support\Table\TableRequest;
use Illuminate\Foundation\Http\FormRequest;

class BulkUpdateCompanyUserStatusRequest extends FormRequest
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
            'ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'status' => ['required', 'boolean'],
        ];
    }
}
