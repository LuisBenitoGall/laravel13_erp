<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Models\Functionality;
use Illuminate\Foundation\Http\FormRequest;

class ReorderModuleFunctionalitiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reorder', Functionality::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ordered_ids' => ['required', 'array', 'list'],
            'ordered_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /** @return list<int> */
    public function orderedIds(): array
    {
        /** @var list<int|string> $ids */
        $ids = $this->validated('ordered_ids');

        return array_map(intval(...), $ids);
    }
}
