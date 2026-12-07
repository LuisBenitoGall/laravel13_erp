<?php

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Admin\Actions\CreateNumberingPattern;
use App\Domains\Admin\Actions\DeleteNumberingPattern;
use App\Domains\Admin\Actions\UpdateNumberingPattern;
use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Models\NumberingPattern;
use App\Domains\Catalog\Http\Requests\ProductPatternTableRequest;
use App\Domains\Catalog\Http\Requests\StoreProductPatternRequest;
use App\Domains\Catalog\Http\Requests\UpdateProductPatternRequest;
use App\Domains\Catalog\Http\Resources\ProductPatternResource;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * CRUD «Artículos patrones»: NumberingPattern (Admin) con doc_type=product.
 */
class ProductPatternController extends Controller
{
    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', [NumberingPattern::class, NumberingDocType::Product]);

        return Inertia::render('Catalog/ProductPatterns/Index');
    }

    public function table(ProductPatternTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', [NumberingPattern::class, NumberingDocType::Product]);

        $query = NumberingPattern::query()->ofDocType(NumberingDocType::Product);

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, NumberingPatternStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name', 'slug'])
            ->request($request)
            ->through(ProductPatternResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', [NumberingPattern::class, NumberingDocType::Product]);

        return Inertia::render('Catalog/ProductPatterns/Create', [
            'limits' => [
                'max_segments' => StoreProductPatternRequest::MAX_SEGMENTS,
                'max_text_length' => StoreProductPatternRequest::MAX_TEXT_LENGTH,
                'max_digits_width' => StoreProductPatternRequest::MAX_DIGITS_WIDTH,
            ],
        ]);
    }

    public function store(StoreProductPatternRequest $request, CreateNumberingPattern $action): RedirectResponse
    {
        $pattern = $action->handle(NumberingDocType::Product, $request->validated());

        return to_route('products.patterns.edit', $pattern)
            ->with('success', __('patron_creado'));
    }

    public function edit(NumberingPattern $productPattern): InertiaResponse
    {
        $this->authorize('update', $productPattern);

        return Inertia::render('Catalog/ProductPatterns/Edit', [
            'pattern' => ProductPatternResource::make($productPattern)->resolve(),
        ]);
    }

    public function update(
        UpdateProductPatternRequest $request,
        NumberingPattern $productPattern,
        UpdateNumberingPattern $action,
    ): RedirectResponse {
        $action->handle($productPattern, $request->validated());

        return back()->with('success', __('patron_actualizado'));
    }

    public function destroy(NumberingPattern $productPattern, DeleteNumberingPattern $action): RedirectResponse
    {
        $this->authorize('delete', $productPattern);
        $action->handle($productPattern);

        return to_route('products.patterns.index')
            ->with('success', __('patron_eliminado'));
    }
}
