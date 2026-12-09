<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CommercialLinkCodeSide;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\CustomerProvider;
use App\Support\Tenancy\CurrentCompany;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

/**
 * Códigos del vínculo desde un circuito: solo el lado propio.
 * Patrón Active de la sesión XOR legacy; `clear_own_code` resetea la emisión.
 * Mitad ajena y código manual suelto (`*_code` sin patrón) = prohibited.
 */
abstract class UpdateCommercialLinkCodesRequest extends FormRequest
{
    public const MAX_CODE_LENGTH = 255;

    abstract public function link(): CustomerProvider;

    abstract public function ownSide(): CommercialLinkCodeSide;

    protected function prepareForValidation(): void
    {
        $side = $this->ownSide();
        $normalized = [];

        foreach ([$side->legacyColumn(), $side->patternColumn()] as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $value = $this->input($key);

            if (is_string($value)) {
                $value = trim($value) === '' ? null : trim($value);
            }

            $normalized[$key] = $value;
        }

        if ($this->exists('clear_own_code')) {
            $normalized['clear_own_code'] = filter_var(
                $this->input('clear_own_code'),
                FILTER_VALIDATE_BOOLEAN,
            );
        }

        $this->merge($normalized);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $own = $this->ownSide();
        $other = $own->other();

        $rules = [
            'clear_own_code' => ['sometimes', 'boolean'],
            $other->codeColumn() => ['prohibited'],
            $other->legacyColumn() => ['prohibited'],
            $other->patternColumn() => ['prohibited'],
            // El código nuevo solo nace de NumberingService; no se informa a mano.
            $own->codeColumn() => ['prohibited'],
        ];

        if ($this->boolean('clear_own_code')) {
            $rules[$own->legacyColumn()] = ['prohibited'];
            $rules[$own->patternColumn()] = ['prohibited'];

            return $rules;
        }

        if ($this->link()->getAttribute($own->patternColumn()) !== null) {
            $rules[$own->legacyColumn()] = ['prohibited'];
            $rules[$own->patternColumn()] = ['prohibited'];

            return $rules;
        }

        $rules[$own->legacyColumn()] = ['sometimes', 'nullable', 'string', 'max:'.self::MAX_CODE_LENGTH];
        $rules[$own->patternColumn()] = ['sometimes', 'nullable', 'integer', $this->activePatternOfSession($own)];

        return $rules;
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->boolean('clear_own_code')) {
                    return;
                }

                $own = $this->ownSide();
                $legacy = $this->input($own->legacyColumn());
                $pattern = $this->input($own->patternColumn());

                if ($pattern !== null && $legacy !== null) {
                    $validator->errors()->add($own->patternColumn(), __('codigo_xor_legacy'));
                }
            },
        ];
    }

    private function activePatternOfSession(CommercialLinkCodeSide $side): Exists
    {
        $companyId = app(CurrentCompany::class)->id();

        return Rule::exists('numbering_patterns', 'id')->where(function ($query) use ($companyId, $side): void {
            $query->where('company_id', $companyId)
                ->where('doc_type', $side->docType()->value)
                ->where('status', NumberingPatternStatus::Active->value)
                ->whereNull('deleted_at');
        });
    }
}
