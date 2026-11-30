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
            $defaultRaw = $this->input('default_unit_id');
            $defaultId = $defaultRaw === null || $defaultRaw === ''
                ? null
                : (int) $defaultRaw;

            if ($ids === []) {
                if ($defaultId !== null) {
                    $v->errors()->add('default_unit_id', __('unidad_default_requiere_adoptadas'));
                }

                return;
            }

            if ($defaultId === null) {
                $v->errors()->add('default_unit_id', __('unidad_default_obligatoria'));

                return;
            }

            if (! in_array($defaultId, $ids, true)) {
                $v->errors()->add('default_unit_id', __('unidad_default_debe_estar_en_adoptadas'));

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
}
