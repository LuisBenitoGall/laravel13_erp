<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Enums\NumberingSegmentType;
use App\Domains\Admin\Http\Controllers\CommercialPatternController;
use App\Domains\Admin\Models\NumberingPattern;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Alta de patrón customer/provider; el `doc_type` lo fija el controller de la ruta. */
class StoreNumberingPatternRequest extends FormRequest
{
    public const MAX_SEGMENTS = 8;

    public const MAX_TEXT_LENGTH = 30;

    public const MAX_DIGITS_WIDTH = 20;

    public function authorize(): bool
    {
        return $this->user()->can('create', [NumberingPattern::class, $this->docType()]);
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status');

        $this->merge([
            'status' => is_string($status) && $status !== ''
                ? $status
                : NumberingPatternStatus::Inactive->value,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $text = NumberingSegmentType::Text->value;
        $digits = NumberingSegmentType::Digits->value;

        return [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(NumberingPatternStatus::class)],
            'is_default' => ['sometimes', 'boolean'],
            'segments' => ['required', 'array', 'min:1', 'max:'.self::MAX_SEGMENTS],
            'segments.*' => ['required', 'array'],
            'segments.*.type' => ['required', Rule::enum(NumberingSegmentType::class)],
            'segments.*.value' => ["required_if:segments.*.type,{$text}", 'nullable', 'string', 'max:'.self::MAX_TEXT_LENGTH],
            'segments.*.width' => ["required_if:segments.*.type,{$digits}", 'nullable', 'integer', 'between:1,'.self::MAX_DIGITS_WIDTH],
            'slug' => ['prohibited'],
            'doc_type' => ['prohibited'],
            'yearly_reset' => ['prohibited'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $segments = $this->input('segments');

                if (! is_array($segments) || $validator->errors()->has('segments')) {
                    return;
                }

                $hasDigits = collect($segments)->contains(
                    fn (mixed $segment): bool => is_array($segment)
                        && ($segment['type'] ?? null) === NumberingSegmentType::Digits->value,
                );

                if (! $hasDigits) {
                    $validator->errors()->add('segments', __('patron_requiere_digitos'));
                }
            },
        ];
    }

    private function docType(): NumberingDocType
    {
        $controller = $this->route()?->getController();

        abort_unless($controller instanceof CommercialPatternController, 404);

        return $controller->docType();
    }
}
