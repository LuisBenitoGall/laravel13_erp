<?php

namespace App\Domains\Admin\Http\Requests;

use App\Domains\Admin\Enums\CommercialLinkRole;
use App\Domains\Admin\Enums\CompanyStatus;
use App\Domains\Admin\Models\Company;
use App\Rules\ValidCompanyTaxId;
use App\Support\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create cliente/proveedor: Company existente XOR alta mínima tutelada (+ checkbox inverso).
 * Sin pricing (default `none` en la Action). La subclase fija el rol y la autorización.
 */
abstract class StoreCommercialLinkRequest extends FormRequest
{
    abstract protected function role(): CommercialLinkRole;

    /** Campo del selector (`customer_id` | `provider_id`). */
    protected function counterpartField(): string
    {
        return $this->role() === CommercialLinkRole::Customer ? 'customer_id' : 'provider_id';
    }

    /** Checkbox del vínculo inverso (`also_provider` | `also_customer`). */
    protected function inverseField(): string
    {
        return $this->role() === CommercialLinkRole::Customer ? 'also_provider' : 'also_customer';
    }

    protected function prepareForValidation(): void
    {
        $nif = $this->input('nif');

        $this->merge([
            'nif' => is_string($nif) ? mb_strtoupper(trim($nif)) : $nif,
            $this->inverseField() => $this->boolean($this->inverseField()),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $field = $this->counterpartField();
        $sessionId = app(CurrentCompany::class)->id();
        $newCompanyRequired = fn (): bool => ! $this->filled($field);

        $uniqueLink = $this->role() === CommercialLinkRole::Customer
            ? Rule::unique('customer_providers', 'customer_id')
                ->where(fn ($query) => $query
                    ->where('provider_id', $sessionId)
                    ->whereNull('deleted_at'))
            : Rule::unique('customer_providers', 'provider_id')
                ->where(fn ($query) => $query
                    ->where('customer_id', $sessionId)
                    ->whereNull('deleted_at'));

        return [
            $field => [
                'nullable',
                'integer',
                Rule::exists(Company::class, 'id')
                    ->whereIn('status', [CompanyStatus::Active->value, CompanyStatus::Draft->value])
                    ->whereNotNull('nif')
                    ->whereNull('deleted_at'),
                Rule::notIn($sessionId !== null ? [$sessionId] : []),
                $uniqueLink,
            ],
            'name' => [Rule::requiredIf($newCompanyRequired), 'nullable', 'string', 'max:255'],
            'tradename' => ['nullable', 'string', 'max:255'],
            'nif' => [
                Rule::requiredIf($newCompanyRequired),
                'nullable',
                'string',
                'max:12',
                new ValidCompanyTaxId,
                Rule::unique('companies', 'nif')->whereNull('deleted_at'),
            ],
            $this->inverseField() => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $field = $this->counterpartField();

            if ($this->filled($field)
                && ($this->filled('name') || $this->filled('tradename') || $this->filled('nif'))) {
                $v->errors()->add($field, __('cliente_alta_xor'));
            }

            $sessionId = app(CurrentCompany::class)->id();

            if ($sessionId !== null && $this->filled($field) && (int) $this->input($field) === $sessionId) {
                $v->errors()->add($field, __('cliente_no_puede_ser_empresa_sesion'));
            }
        });
    }

    /**
     * Datos listos para `LinkCommercialCounterpart`.
     *
     * @return array{counterpart_id: int|null, new_company: array{name: string, tradename: string|null, nif: string}|null, also_inverse: bool}
     */
    public function linkPayload(): array
    {
        $field = $this->counterpartField();
        $existingId = $this->filled($field) ? (int) $this->input($field) : null;

        return [
            'counterpart_id' => $existingId,
            'new_company' => $existingId === null
                ? [
                    'name' => (string) $this->input('name'),
                    'tradename' => $this->filled('tradename') ? (string) $this->input('tradename') : null,
                    'nif' => (string) $this->input('nif'),
                ]
                : null,
            'also_inverse' => $this->boolean($this->inverseField()),
        ];
    }
}
