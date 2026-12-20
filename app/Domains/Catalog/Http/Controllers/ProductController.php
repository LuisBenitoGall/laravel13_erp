<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Catalog\Actions\BulkDeleteProducts;
use App\Domains\Catalog\Actions\BulkUpdateProductStatus;
use App\Domains\Catalog\Actions\CreateProduct;
use App\Domains\Catalog\Actions\DeleteProduct;
use App\Domains\Catalog\Actions\RecordProductPrice;
use App\Domains\Catalog\Actions\SyncProductUnits;
use App\Domains\Catalog\Actions\UpdateProduct;
use App\Domains\Catalog\Actions\UpdateProductStatus;
use App\Domains\Catalog\Enums\CategoryStatus;
use App\Domains\Catalog\Enums\FamilyStatus;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Enums\TagStatus;
use App\Domains\Catalog\Http\Requests\BulkDeleteProductsRequest;
use App\Domains\Catalog\Http\Requests\BulkUpdateProductStatusRequest;
use App\Domains\Catalog\Http\Requests\ProductTableRequest;
use App\Domains\Catalog\Http\Requests\RecordProductPriceRequest;
use App\Domains\Catalog\Http\Requests\StoreProductRequest;
use App\Domains\Catalog\Http\Requests\SyncProductUnitsRequest;
use App\Domains\Catalog\Http\Requests\UpdateProductRequest;
use App\Domains\Catalog\Http\Requests\UpdateProductStatusRequest;
use App\Domains\Catalog\Http\Resources\ProductResource;
use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Family;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\Tag;
use App\Domains\Catalog\Support\PremiumProductInertiaData;
use App\Domains\Catalog\Support\ProductPriceInertiaData;
use App\Domains\Catalog\Support\ProductQuickViewData;
use App\Domains\Catalog\Support\ProductUnitInertiaData;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ProductController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', Product::class);

        return Inertia::render('Catalog/Products/Index', [
            'family_options' => $this->activeFamilyOptions(),
            'category_options' => $this->activeCategoryOptions(),
            'tag_options' => $this->activeTagOptions(),
        ]);
    }

    public function table(ProductTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query();

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, ProductStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name', 'ref', 'manual_ref'])
            ->filterUsing('category_id', function (Builder $builder, string $type, mixed $value): void {
                $ids = self::filterIdList($value);
                if ($ids === []) {
                    return;
                }

                $builder->whereHas(
                    'categories',
                    fn (Builder $q) => $q->whereIn('categories.id', $ids),
                );
            })
            ->filterUsing('tag_id', function (Builder $builder, string $type, mixed $value): void {
                $ids = self::filterIdList($value);
                if ($ids === []) {
                    return;
                }

                $builder->whereHas(
                    'tags',
                    fn (Builder $q) => $q->whereIn('tags.id', $ids),
                );
            })
            ->request($request)
            ->through(ProductResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Product::class);

        return Inertia::render('Catalog/Products/Create');
    }

    public function store(StoreProductRequest $request, CreateProduct $action): RedirectResponse
    {
        $product = $action->handle($request->validated());

        return to_route('products.edit', $product)
            ->with('success', __('producto_creado'));
    }

    public function edit(Product $product): InertiaResponse
    {
        $this->authorize('update', $product);

        $product->load(['categories:id', 'tags:id', 'units']);

        $images = $product->images()
            ->orderByDesc('featured')
            ->orderBy('id')
            ->get()
            ->map(fn ($image): array => [
                'id' => $image->id,
                'url' => $image->url(),
                'featured' => (bool) $image->featured,
                'public' => (bool) $image->public,
            ])
            ->all();

        $docs = $product->docs()
            ->orderBy('id')
            ->get()
            ->map(fn ($doc): array => [
                'id' => $doc->id,
                'original_name' => $doc->original_name,
                'mime' => $doc->mime,
                'size_bytes' => (int) $doc->size_bytes,
                'public' => (bool) $doc->public,
                'download_url' => $doc->downloadUrl(),
                'created_at' => $doc->created_at?->toIso8601String(),
            ])
            ->all();

        $user = request()->user();
        $canManage = $user?->can('update', $product) ?? false;

        return Inertia::render('Catalog/Products/Edit', [
            'product' => ProductResource::make($product)->resolve(),
            'images' => $images,
            'docs' => $docs,
            'family_options' => $this->familyOptions($product),
            'category_options' => $this->categoryOptions($product),
            'tag_options' => $this->tagOptions($product),
            'pattern_options' => $product->ref === null ? $this->patternOptions() : [],
            ...ProductUnitInertiaData::for($product),
            ...ProductPriceInertiaData::for($product),
            ...PremiumProductInertiaData::forProduct($product),
            'can' => [
                'manage_images' => $canManage,
                'manage_docs' => $canManage,
                'manage_units' => $canManage,
                'manage_prices' => $canManage,
                'manage_premium' => $canManage,
                'create_tags' => $user?->can('create', Tag::class) ?? false,
            ],
            'image_limits' => [
                'max_files' => (int) config('product_images.max_per_product', 20),
                'max_kilobytes' => (int) config('product_images.max_kilobytes', 1024),
            ],
            'doc_limits' => [
                'max_files' => (int) config('product_docs.max_per_product', 30),
                'max_kilobytes' => (int) config('product_docs.max_kilobytes', 20480),
            ],
        ]);
    }

    public function syncUnits(
        SyncProductUnitsRequest $request,
        Product $product,
        SyncProductUnits $action,
    ): RedirectResponse {
        /** @var list<int|string> $unitIds */
        $unitIds = $request->validated('unit_ids');
        $defaultId = $request->validated('default_unit_id');
        $baseId = $request->validated('base_unit_id');
        /** @var array<string|int, string|int|float> $factors */
        $factors = $request->validated('factors') ?? [];
        $moq = (string) $request->validated('moq');
        $saleIncrement = (string) $request->validated('sale_increment');
        $action->handle(
            $product,
            $unitIds,
            $defaultId !== null ? (int) $defaultId : null,
            $baseId !== null ? (int) $baseId : null,
            $factors,
            $moq,
            $saleIncrement,
        );

        return back()->with('success', __('unidades_producto_actualizadas'));
    }

    public function recordPrice(
        RecordProductPriceRequest $request,
        Product $product,
        RecordProductPrice $action,
    ): RedirectResponse {
        $action->handle(
            $product,
            (string) $request->validated('reference_cost'),
            (string) $request->validated('base_sale_price'),
        );

        return back()->with('success', __('precios_producto_actualizados'));
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        UpdateProduct $action,
    ): RedirectResponse {
        $action->handle($product, $request->validated());

        return back()->with('success', __('producto_actualizado'));
    }

    public function destroy(Product $product, DeleteProduct $action): RedirectResponse
    {
        $this->authorize('delete', $product);
        $action->handle($product);

        return to_route('products.index')
            ->with('success', __('producto_eliminado'));
    }

    public function updateStatus(
        UpdateProductStatusRequest $request,
        Product $product,
        UpdateProductStatus $action,
    ): JsonResponse {
        $this->authorize('update', $product);

        $status = ProductStatus::from($request->validated('status'));
        $updated = $action->handle($product, $status);

        return response()->json([
            'status' => $updated->status->value,
        ]);
    }

    public function bulkStatus(
        BulkUpdateProductStatusRequest $request,
        BulkUpdateProductStatus $action,
    ): RedirectResponse {
        /** @var list<int> $ids */
        $ids = array_map('intval', $request->validated('ids'));
        $status = ProductStatus::from($request->validated('status'));

        foreach ($ids as $id) {
            $product = Product::query()->findOrFail($id);
            $this->authorize('update', $product);
        }

        $action->handle($ids, $status);

        return back()->with(
            'success',
            __($status === ProductStatus::Active ? 'productos_activados' : 'productos_desactivados'),
        );
    }

    public function bulkDelete(
        BulkDeleteProductsRequest $request,
        BulkDeleteProducts $action,
    ): RedirectResponse {
        /** @var list<int> $ids */
        $ids = array_map('intval', $request->validated('ids'));

        foreach ($ids as $id) {
            $product = Product::query()->findOrFail($id);
            $this->authorize('delete', $product);
        }

        $action->handle($ids);

        return back()->with('success', __('productos_eliminados'));
    }

    public function quick(Product $product, ProductQuickViewData $quickView): JsonResponse
    {
        $this->authorize('view', $product);

        /** @var User $actor */
        $actor = request()->user();
        $canEdit = Gate::forUser($actor)->allows('update', $product);

        return response()->json($quickView->build($product, $canEdit));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function familyOptions(Product $product): array
    {
        $linkedId = $product->family_id;

        return Family::query()
            ->where(function ($query) use ($linkedId): void {
                $query->where('status', FamilyStatus::Active);
                if ($linkedId !== null) {
                    $query->orWhere('id', $linkedId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Family $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string, depth: int}>
     */
    private function categoryOptions(Product $product): array
    {
        /** @var Collection<int, int> $linkedIds */
        $linkedIds = $product->categories->pluck('id');

        $all = Category::query()->get(['id', 'name', 'parent_id', 'status']);
        $byId = $all->keyBy('id');

        return $all
            ->filter(fn (Category $row): bool => $row->status === CategoryStatus::Active
                || $linkedIds->contains($row->id))
            ->map(fn (Category $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name,
                'depth' => $this->categoryDepth($row, $byId),
                'sort_key' => $this->categoryPathLabel($row, $byId),
            ])
            ->sortBy('sort_key', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (array $row): array => [
                'value' => $row['value'],
                'label' => $row['label'],
                'depth' => $row['depth'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function tagOptions(Product $product): array
    {
        /** @var Collection<int, int> $linkedIds */
        $linkedIds = $product->tags->pluck('id');

        return Tag::query()
            ->where(function ($query) use ($linkedIds): void {
                $query->where('status', TagStatus::Active);
                if ($linkedIds->isNotEmpty()) {
                    $query->orWhereIn('id', $linkedIds);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Tag $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Patrones Active de producto de la company (asignación de `ref` en Edit).
     *
     * @return list<array{value: string, label: string}>
     */
    private function patternOptions(): array
    {
        return NumberingPattern::query()
            ->ofDocType(NumberingDocType::Product)
            ->where('status', NumberingPatternStatus::Active)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'segments'])
            ->map(fn (NumberingPattern $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name.' ('.$row->preview().')',
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Category>  $byId
     */
    private function categoryPathLabel(Category $category, Collection $byId): string
    {
        $parts = [$category->name];
        $parentId = $category->parent_id;

        while ($parentId !== null && $byId->has($parentId)) {
            /** @var Category $parent */
            $parent = $byId->get($parentId);
            array_unshift($parts, $parent->name);
            $parentId = $parent->parent_id;
        }

        return implode(' › ', $parts);
    }

    /**
     * @param  Collection<int, Category>  $byId
     */
    private function categoryDepth(Category $category, Collection $byId): int
    {
        $depth = 0;
        $parentId = $category->parent_id;

        while ($parentId !== null && $byId->has($parentId)) {
            $depth++;
            /** @var Category $parent */
            $parent = $byId->get($parentId);
            $parentId = $parent->parent_id;
        }

        return $depth;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function activeFamilyOptions(): array
    {
        return Family::query()
            ->where('status', FamilyStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Family $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string, depth: int}>
     */
    private function activeCategoryOptions(): array
    {
        $all = Category::query()
            ->where('status', CategoryStatus::Active)
            ->get(['id', 'name', 'parent_id', 'status']);
        $byId = $all->keyBy('id');

        return $all
            ->map(fn (Category $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name,
                'depth' => $this->categoryDepth($row, $byId),
                'sort_key' => $this->categoryPathLabel($row, $byId),
            ])
            ->sortBy('sort_key', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (array $row): array => [
                'value' => $row['value'],
                'label' => $row['label'],
                'depth' => $row['depth'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function activeTagOptions(): array
    {
        return Tag::query()
            ->where('status', TagStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Tag $row): array => [
                'value' => (string) $row->id,
                'label' => $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Normaliza value escalar o lista del canal filter a ids enteros (OR).
     *
     * @return list<int>
     */
    private static function filterIdList(mixed $value): array
    {
        $raw = is_array($value) ? $value : [$value];

        return collect($raw)
            ->filter(fn (mixed $item): bool => $item !== null && $item !== '')
            ->map(fn (mixed $item): int => (int) $item)
            ->unique()
            ->values()
            ->all();
    }
}
