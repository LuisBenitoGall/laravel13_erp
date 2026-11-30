<?php

namespace App\Domains\Catalog\Http\Requests;

use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SyncProductUnitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Product $product */
        $product = $this->route('product');

        return $this->user()?->can('update', $product) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unit_ids' => ['present', 'array'],
            'unit_ids.*' => ['integer', 'distinct'],
            'default_unit_id' => ['nullable', 'integer'],
            'base_unit_id' => ['nullable', 'integer'],
            'factors' => ['nullable', 'array'],
            'factors.*' => ['nullable', 'numeric'],
            'moq' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'sale_increment' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            /** @var Product $product */
            $product = $this->route('product');

            /** @var list<int|string>|null $rawIds */
            $rawIds = $this->input('unit_ids');
            $ids = array_values(array_unique(array_map('intval', $rawIds ?? [])));
            $defaultId = $this->nullableInt('default_unit_id');
            $baseId = $this->nullableInt('base_unit_id');
            /** @var array<string, mixed> $factors */
            $factors = is_array($this->input('factors')) ? $this->input('factors') : [];

            if ($ids === []) {
                if ($defaultId !== null) {
                    $v->errors()->add('default_unit_id', __('unidad_default_requiere_adoptadas'));
                }
                if ($baseId !== null) {
                    $v->errors()->add('base_unit_id', __('unidad_base_requiere_adoptadas'));
                }

                return;
            }

            if ($defaultId === null) {
                $v->errors()->add('default_unit_id', __('unidad_default_obligatoria'));
            } elseif (! in_array($defaultId, $ids, true)) {
                $v->errors()->add('default_unit_id', __('unidad_default_debe_estar_en_adoptadas'));
            }

            if ($baseId === null) {
                $v->errors()->add('base_unit_id', __('unidad_base_obligatoria'));
            } elseif (! in_array($baseId, $ids, true)) {
                $v->errors()->add('base_unit_id', __('unidad_base_debe_estar_en_adoptadas'));
            }

            foreach ($ids as $id) {
                if ($baseId !== null && $id === $baseId) {
                    continue;
                }

                $key = (string) $id;
                $raw = array_key_exists($key, $factors) ? $factors[$key] : null;
                if ($raw === null || $raw === '') {
                    $v->errors()->add("factors.{$id}", __('unidad_coef_obligatorio'));

                    continue;
                }

                $asString = is_string($raw) ? trim($raw) : (string) $raw;
                $asString = str_replace(',', '.', $asString);

                if (! is_numeric($asString) || bccomp($asString, '0', 6) <= 0) {
                    $v->errors()->add("factors.{$id}", __('unidad_coef_debe_ser_positivo'));
                }
            }

            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $existingLinked = $product->units()
                ->pluck('units.id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $newIds = array_values(array_diff($ids, $existingLinked));

            $found = Unit::query()
                ->whereIn('id', $ids)
                ->get(['id', 'status']);

            if ($found->count() !== count($ids)) {
                $v->errors()->add('unit_ids', __('unidad_inexistente'));

                return;
            }

            $inactiveNew = $found
                ->filter(fn (Unit $unit): bool => in_array((int) $unit->id, $newIds, true)
                    && $unit->status !== UnitStatus::Active)
                ->pluck('id')
                ->all();

            if ($inactiveNew !== []) {
                $v->errors()->add('unit_ids', __('unidad_nueva_debe_estar_activa'));
            }
        });
    }

    private function nullableInt(string $key): ?int
    {
        $raw = $this->input($key);

        if ($raw === null || $raw === '') {
            return null;
        }

        return (int) $raw;
    }
}
