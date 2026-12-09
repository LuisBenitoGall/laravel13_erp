<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\NumberingPattern;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Edición de meta (nombre, estado, default) de un patrón customer/provider; segmentos inmutables. */
class UpdateNumberingPatternRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pattern = collect($this->route()?->parameters() ?? [])
            ->first(fn (mixed $parameter): bool => $parameter instanceof NumberingPattern);

        return $pattern !== null && $this->user()->can('update', $pattern);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(NumberingPatternStatus::class)],
            'is_default' => ['sometimes', 'boolean'],
            'segments' => ['prohibited'],
            'slug' => ['prohibited'],
            'doc_type' => ['prohibited'],
            'yearly_reset' => ['prohibited'],
        ];
    }
}
