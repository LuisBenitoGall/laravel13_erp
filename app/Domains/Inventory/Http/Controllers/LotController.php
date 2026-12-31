<?php

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\CreateLot;
use App\Domains\Inventory\Actions\DeleteLot;
use App\Domains\Inventory\Http\Requests\InventoryHistoryTableRequest;
use App\Domains\Inventory\Http\Requests\LotTableRequest;
use App\Domains\Inventory\Http\Requests\StoreLotRequest;
use App\Domains\Inventory\Http\Resources\InventoryHistoryResource;
use App\Domains\Inventory\Http\Resources\LotResource;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Support\LotBalance;
use App\Domains\Inventory\Support\StockBalance;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LotController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Lot::class);

        return Inertia::render('Inventory/Lots/Index', [
            'can' => [
                'create' => $request->user()?->can('lots.create') ?? false,
                'delete' => $request->user()?->can('lots.delete') ?? false,
                'viewAny' => $request->user()?->can('lots.viewAny') ?? false,
            ],
        ]);
    }

    public function table(LotTableRequest $request, TableBuilder $table): JsonResponse
    {
        $this->authorize('viewAny', Lot::class);

        $query = $this->indexQuery();

        if ($request->sorts() === []) {
            $query->orderBy('product_name');
        }

        return $table->for($query)
            ->filterUsing('search', function (Builder $query, string $type, mixed $value): void {
                $term = '%'.(string) $value.'%';
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('products.name', 'like', $term)
                        ->orWhere('products.ref', 'like', $term)
                        ->orWhere('products.manual_ref', 'like', $term);
                });
            })
            ->filterUsing('product_name', function (Builder $query, string $type, mixed $value): void {
                $query->where('products.name', 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('product_ref', function (Builder $query, string $type, mixed $value): void {
                $term = '%'.(string) $value.'%';
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('products.ref', 'like', $term)
                        ->orWhere('products.manual_ref', 'like', $term);
                });
            })
            ->request($request)
            ->through(LotResource::class)
            ->json();
    }

    public function productLots(Request $request, Product $product, LotBalance $balances): JsonResponse
    {
        $this->authorize('viewAny', Lot::class);
        $this->assertEligibleProduct($product);

        $canDelete = $request->user()?->can('lots.delete') ?? false;

        $lots = Lot::query()
            ->where('product_id', $product->id)
            ->orderByRaw('LOWER(code)')
            ->orderBy('id')
            ->get()
            ->map(function (Lot $lot) use ($balances, $canDelete): array {
                $empty = $balances->isEmpty($lot);

                return [
                    'id' => $lot->id,
                    'code' => $lot->code,
                    'created_at' => $lot->created_at?->toIso8601String(),
                    'balance' => $balances->companyBalance($lot),
                    'locations' => $balances->locations($lot),
                    'can_delete' => $empty && $canDelete,
                ];
            })
            ->values();

        return response()->json(['data' => $lots]);
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Lot::class);

        $products = Product::query()
            ->where('stock_management', true)
            ->where('batch_management', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'ref' => $product->ref ?: $product->manual_ref,
            ])
            ->values();

        return Inertia::render('Inventory/Lots/Create', [
            'products' => $products,
        ]);
    }

    public function store(StoreLotRequest $request, CreateLot $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('stocks.lots.index')
            ->with('success', __('lote_creado'));
    }

    public function history(Lot $lot): InertiaResponse
    {
        abort_unless($lot->belongsToCurrentCompany(), 404);

        $this->authorize('view', $lot);

        $lot->load('product');

        return Inertia::render('Inventory/Inventory/History', [
            'lot' => [
                'id' => $lot->id,
                'code' => $lot->code,
            ],
            'product' => [
                'id' => $lot->product_id,
                'name' => $lot->product?->name,
            ],
            'can' => [
                'viewAny' => true,
            ],
        ]);
    }

    public function historyTable(
        InventoryHistoryTableRequest $request,
        Lot $lot,
        TableBuilder $table,
        StockBalance $balance,
    ): JsonResponse {
        abort_unless($lot->belongsToCurrentCompany(), 404);

        $this->authorize('view', $lot);

        $product = Product::query()->find($lot->product_id);
        abort_if($product === null, 404);

        $query = $balance->historyQuery($product, $lot->id);

        if ($request->sorts() === []) {
            $query->orderByDesc('stocks.created_at')->orderByDesc('stocks.id');
        }

        return $table->for($query)
            ->filterUsing('search', function (Builder $query, string $type, mixed $value): void {
                $term = '%'.(string) $value.'%';
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('stores.name', 'like', $term)
                        ->orWhere('stock_movements.name', 'like', $term)
                        ->orWhere('store_bins.code', 'like', $term);
                });
            })
            ->filterUsing('created_at', function (Builder $query, string $type, mixed $value): void {
                if ($type !== 'date_between' || ! is_array($value)) {
                    return;
                }

                $from = $value['from'] ?? null;
                $to = $value['to'] ?? null;
                $from = is_string($from) && $from !== '' ? $from : null;
                $to = is_string($to) && $to !== '' ? $to : null;

                if ($from !== null && $to !== null && $from > $to) {
                    [$from, $to] = [$to, $from];
                }

                if ($from !== null) {
                    $query->whereDate('stocks.created_at', '>=', $from);
                }

                if ($to !== null) {
                    $query->whereDate('stocks.created_at', '<=', $to);
                }
            })
            ->filterUsing('store_name', function (Builder $query, string $type, mixed $value): void {
                $query->where('stores.name', 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('movement_name', function (Builder $query, string $type, mixed $value): void {
                $query->where('stock_movements.name', 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('bin_code', function (Builder $query, string $type, mixed $value): void {
                $query->where('store_bins.code', 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('quantity', function (Builder $query, string $type, mixed $value): void {
                $query->whereRaw(
                    "(CASE WHEN stocks.operation = 'r' THEN -stocks.qty ELSE stocks.qty END + 0) = (? + 0)",
                    [StockBalance::format($value)],
                );
            })
            ->filterUsing('result', function (Builder $query, string $type, mixed $value): void {
                $query->where('stocks.result', '=', StockBalance::format($value));
            })
            ->request($request)
            ->through(InventoryHistoryResource::class)
            ->json();
    }

    public function destroy(Lot $lot, DeleteLot $action): RedirectResponse
    {
        abort_unless($lot->belongsToCurrentCompany(), 404);

        $this->authorize('delete', $lot);
        $action->handle($lot);

        return to_route('stocks.lots.index')
            ->with('success', __('lote_eliminado'));
    }

    /** @return Builder<Product> */
    private function indexQuery(): Builder
    {
        $lotsCount = Lot::query()
            ->selectRaw('count(*)')
            ->whereColumn('lots.product_id', 'products.id')
            ->whereColumn('lots.company_id', 'products.company_id');

        return Product::query()
            ->select('products.*')
            ->selectRaw('products.name as product_name')
            ->selectRaw('COALESCE(NULLIF(products.ref, \'\'), products.manual_ref) as product_ref')
            ->selectSub($lotsCount, 'lots_count')
            ->where('products.stock_management', true)
            ->where('products.batch_management', true);
    }

    private function assertEligibleProduct(Product $product): void
    {
        abort_unless(
            $product->belongsToCurrentCompany()
            && $product->stock_management
            && $product->batch_management,
            404,
        );
    }
}
