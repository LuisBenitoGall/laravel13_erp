<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Models\Functionality;
use App\Domains\Admin\Models\Module;
use App\Domains\Admin\Support\MenuCatalogCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persiste el orden de las Functionalities (no eliminadas) de un Module: `sort = (i+1)*10`.
 * Exige la permutación exacta del conjunto del módulo.
 */
class ReorderModuleFunctionalities
{
    /** @param  list<int>  $orderedIds */
    public function handle(Module $module, array $orderedIds): void
    {
        DB::transaction(function () use ($module, $orderedIds): void {
            $functionalities = Functionality::query()
                ->where('module_id', $module->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $isExactSet = count($orderedIds) === $functionalities->count()
                && count(array_unique($orderedIds)) === count($orderedIds)
                && array_diff($orderedIds, $functionalities->keys()->all()) === [];

            if (! $isExactSet) {
                throw ValidationException::withMessages([
                    'ordered_ids' => __('funcionalidades_orden_incompleto'),
                ]);
            }

            foreach ($orderedIds as $index => $id) {
                /** @var Functionality $functionality */
                $functionality = $functionalities->get($id);
                $functionality->sort = ($index + 1) * 10;
                $functionality->save();
            }
        });

        MenuCatalogCache::forget();
    }
}
