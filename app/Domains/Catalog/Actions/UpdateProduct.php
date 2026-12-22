<?php

namespace App\Domains\Catalog\Actions;

use App\Domains\Admin\Actions\AllocateDocumentNumber;
use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Catalog\Enums\ProductType;
use App\Domains\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateProduct
{
    public function __construct(
        private readonly AllocateDocumentNumber $allocateNumber,
    ) {}

    /** @param  array<string, mixed>  $data */
    public function handle(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $patternId = isset($data['numbering_pattern_id']) ? (int) $data['numbering_pattern_id'] : null;

            unset($data['type'], $data['ref'], $data['numbering_pattern_id']);

            $syncCategories = array_key_exists('category_ids', $data);
            $syncTags = array_key_exists('tag_ids', $data);

            $categoryIds = $syncCategories
                ? array_map('intval', $data['category_ids'] ?? [])
                : null;
            $tagIds = $syncTags
                ? array_map('intval', $data['tag_ids'] ?? [])
                : null;

            unset($data['category_ids'], $data['tag_ids']);

            if (array_key_exists('family_id', $data) && $data['family_id'] === '') {
                $data['family_id'] = null;
            }

            $data = $this->normalizeStockFlags($product, $data);

            $product->update($data);

            if ($patternId !== null) {
                $this->assignRef($product, $patternId);
            }

            if ($syncCategories) {
                $product->categories()->sync($categoryIds ?? []);
            }

            if ($syncTags) {
                $product->tags()->sync($tagIds ?? []);
            }

            return $product->refresh();
        });
    }

    /**
     * Servicio: ambos flags false. Físico sin stock: lotes false.
     * Físico con stock: persiste `batch_management` del request si viene.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeStockFlags(Product $product, array $data): array
    {
        if ($product->type === ProductType::Service) {
            $data['stock_management'] = false;
            $data['batch_management'] = false;

            return $data;
        }

        $stock = array_key_exists('stock_management', $data)
            ? (bool) $data['stock_management']
            : (bool) $product->stock_management;

        $data['stock_management'] = $stock;

        if (! $stock) {
            $data['batch_management'] = false;

            return $data;
        }

        if (array_key_exists('batch_management', $data)) {
            $data['batch_management'] = (bool) $data['batch_management'];
        } else {
            unset($data['batch_management']);
        }

        return $data;
    }

    /**
     * Asigna `ref` una sola vez (solo si está vacía); con `ref` ya asignada se ignora
     * cualquier patrón recibido. Unicidad por company entre no borrados: si el valor
     * emitido choca, se rechaza y el rollback devuelve el contador a su estado.
     */
    private function assignRef(Product $product, int $patternId): void
    {
        $currentRef = Product::query()
            ->whereKey($product->id)
            ->lockForUpdate()
            ->value('ref');

        if ($currentRef !== null) {
            return;
        }

        $number = $this->allocateNumber->handle(NumberingDocType::Product, $patternId);

        $taken = Product::query()
            ->where('ref', $number->formatted)
            ->whereKeyNot($product->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'numbering_pattern_id' => __('referencia_generada_duplicada'),
            ]);
        }

        $product->forceFill([
            'ref' => $number->formatted,
            'numbering_pattern_id' => $number->patternId,
        ])->save();
    }
}
