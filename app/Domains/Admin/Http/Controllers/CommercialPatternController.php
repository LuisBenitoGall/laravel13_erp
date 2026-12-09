<?php

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Actions\CreateNumberingPattern;
use App\Domains\Admin\Actions\DeleteNumberingPattern;
use App\Domains\Admin\Actions\UpdateNumberingPattern;
use App\Domains\Admin\Enums\NumberingDocType;
use App\Domains\Admin\Enums\NumberingPatternStatus;
use App\Domains\Admin\Http\Requests\NumberingPatternTableRequest;
use App\Domains\Admin\Http\Requests\StoreNumberingPatternRequest;
use App\Domains\Admin\Http\Requests\UpdateNumberingPatternRequest;
use App\Domains\Admin\Http\Resources\NumberingPatternResource;
use App\Domains\Admin\Models\NumberingPattern;
use App\Http\Controllers\Controller;
use App\Support\Table\ActiveFirstOrder;
use App\Support\Table\TableBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * CRUD de patrones de códigos del vínculo comercial (espejo de «Artículos patrones»).
 * Cada subclase fija su `doc_type`; el binding de ruta ya acota el patrón a ese tipo.
 */
abstract class CommercialPatternController extends Controller
{
    abstract public function docType(): NumberingDocType;

    /** Prefijo del nombre de ruta, p. ej. `admin.customer-patterns`. */
    abstract protected function routePrefix(): string;

    /** Carpeta Inertia, p. ej. `Admin/CustomerPatterns`. */
    abstract protected function pagePrefix(): string;

    public function index(): InertiaResponse
    {
        $this->authorize('viewAny', [NumberingPattern::class, $this->docType()]);

        return Inertia::render($this->pagePrefix().'/Index');
    }

    public function table(NumberingPatternTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', [NumberingPattern::class, $this->docType()]);

        $query = NumberingPattern::query()->ofDocType($this->docType());

        if ($request->sorts() === []) {
            ActiveFirstOrder::apply($query, NumberingPatternStatus::Active, 'name');
        }

        return $table->for($query)
            ->searchable(['name', 'slug'])
            ->request($request)
            ->through(NumberingPatternResource::class)
            ->json();
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', [NumberingPattern::class, $this->docType()]);

        return Inertia::render($this->pagePrefix().'/Create', [
            'limits' => [
                'max_segments' => StoreNumberingPatternRequest::MAX_SEGMENTS,
                'max_text_length' => StoreNumberingPatternRequest::MAX_TEXT_LENGTH,
                'max_digits_width' => StoreNumberingPatternRequest::MAX_DIGITS_WIDTH,
            ],
        ]);
    }

    public function store(StoreNumberingPatternRequest $request, CreateNumberingPattern $action): RedirectResponse
    {
        $pattern = $action->handle($this->docType(), $request->validated());

        return to_route($this->routePrefix().'.edit', $pattern)
            ->with('success', __('patron_creado'));
    }

    public function edit(NumberingPattern $pattern): InertiaResponse
    {
        $this->authorize('update', $pattern);

        return Inertia::render($this->pagePrefix().'/Edit', [
            'pattern' => NumberingPatternResource::make($pattern)->resolve(),
        ]);
    }

    public function update(
        UpdateNumberingPatternRequest $request,
        NumberingPattern $pattern,
        UpdateNumberingPattern $action,
    ): RedirectResponse {
        $action->handle($pattern, $request->validated());

        return back()->with('success', __('patron_actualizado'));
    }

    public function destroy(NumberingPattern $pattern, DeleteNumberingPattern $action): RedirectResponse
    {
        $this->authorize('delete', $pattern);
        $action->handle($pattern);

        return to_route($this->routePrefix().'.index')
            ->with('success', __('patron_eliminado'));
    }
}
