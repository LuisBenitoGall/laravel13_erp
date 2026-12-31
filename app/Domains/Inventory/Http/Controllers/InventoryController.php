<?php

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Admin\Enums\StockMovementStatus;
use App\Domains\Admin\Enums\UnitStatus;
use App\Domains\Admin\Models\StockMovement;
use App\Domains\Admin\Models\Unit;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Actions\RecordStock;
use App\Domains\Inventory\Actions\TransferStock;
use App\Domains\Inventory\Enums\StoreBinStatus;
use App\Domains\Inventory\Enums\StoreStatus;
use App\Domains\Inventory\Http\Requests\InventoryBinTableRequest;
use App\Domains\Inventory\Http\Requests\InventoryHistoryTableRequest;
use App\Domains\Inventory\Http\Requests\InventoryTableRequest;
use App\Domains\Inventory\Http\Requests\StoreInventoryMovementRequest;
use App\Domains\Inventory\Http\Resources\InventoryBinResource;
use App\Domains\Inventory\Http\Resources\InventoryHistoryResource;
use App\Domains\Inventory\Http\Resources\InventoryIndexResource;
use App\Domains\Inventory\Http\Resources\StoreResource;
use App\Domains\Inventory\Models\Lot;
use App\Domains\Inventory\Models\Stock;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Models\StoreBin;
use App\Domains\Inventory\Support\StockBalance;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class InventoryController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Stock::class);

        return Inertia::render('Inventory/Inventory/Index', [
            'can' => [
                'viewAny' => $request->user()?->can('inventory.viewAny') ?? false,
                'create' => $request->user()?->can('inventory.create') ?? false,
            ],
        ]);
    }

    public function table(InventoryTableRequest $request, TableBuilder $table, StockBalance $balance): JsonResponse
    {
        $this->authorize('viewAny', Stock::class);

        $query = $balance->indexQuery();

        if ($request->sorts() === []) {
            $query->orderBy('product_name')->orderBy('store_name');
        }

        return $table->for($query)
            ->filterUsing('search', function (Builder $query, string $type, mixed $value): void {
                $term = '%'.(string) $value.'%';
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('products.name', 'like', $term)
                        ->orWhere('stores.name', 'like', $term);
                });
            })
            ->filterUsing('product_name', function (Builder $query, string $type, mixed $value): void {
                $query->where('products.name', 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('store_name', function (Builder $query, string $type, mixed $value): void {
                $query->where('stores.name', 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('quantity', function (Builder $query, string $type, mixed $value): void {
                $query->where('stock_totals.total', '=', StockBalance::format($value));
            })
            ->request($request)
            ->through(InventoryIndexResource::class)
            ->json();
    }

    public function movements(Request $request, StockBalance $balance): InertiaResponse
    {
        $this->authorize('create', Stock::class);

        $product = $this->resolveDeskProduct($request->query('product'));
        $storeId = $this->resolveDeskStoreId($request->query('store'));
        $lotId = $this->resolveDeskLotId($product, $request->query('lot'));

        return Inertia::render('Inventory/Inventory/Movements', [
            'product' => $product !== null ? $this->productOption($product) : null,
            'movements' => $this->activeMovementOptions(),
            'recent' => $this->recentMovements(),
            'context' => [
                'store_id' => $storeId,
                'movement_id' => $this->optionalPositiveInt($request->query('movement')),
                'bin_id' => $this->optionalPositiveInt($request->query('bin')),
                'lot_id' => $lotId,
            ],
            'stores' => $product !== null ? $this->productStoreRows($product, $balance) : [],
            'can' => [
                'create_lot' => $request->user()?->can('lots.create') ?? false,
            ],
        ]);
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $this->authorize('create', Stock::class);

        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json(['data' => []]);
        }

        $like = '%'.$term.'%';
        $defaultUnit = $this->defaultUnit();

        $products = Product::query()
            ->with('units')
            ->where('stock_management', true)
            ->where(function (Builder $query) use ($like): void {
                $query->where('name', 'like', $like)
                    ->orWhere('ref', 'like', $like)
                    ->orWhere('manual_ref', 'like', $like);
            })
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn (Product $product): array => $this->productOption($product, $defaultUnit))
            ->values();

        return response()->json(['data' => $products]);
    }

    public function productStores(Product $product, StockBalance $balance): JsonResponse
    {
        $this->authorize('create', Stock::class);
        abort_unless($product->belongsToCurrentCompany() && $product->stock_management, 404);

        return response()->json([
            'data' => $this->productStoreRows($product, $balance),
        ]);
    }

    public function productLots(Product $product): JsonResponse
    {
        $this->authorize('create', Stock::class);
        abort_unless(
            $product->belongsToCurrentCompany()
            && $product->stock_management
            && $product->batch_management,
            404,
        );

        $lots = Lot::query()
            ->where('product_id', $product->id)
            ->orderByRaw('LOWER(code)')
            ->orderBy('id')
            ->get(['id', 'code'])
            ->map(fn (Lot $lot): array => [
                'id' => $lot->id,
                'code' => $lot->code,
            ])
            ->values();

        return response()->json(['data' => $lots]);
    }

    public function bins(Store $store): JsonResponse
    {
        $this->authorize('create', Stock::class);
        abort_unless($store->belongsToCurrentCompany(), 404);

        $bins = StoreBin::query()
            ->where('store_id', $store->id)
            ->where('status', StoreBinStatus::Active)
            ->orderBy('code')
            ->get(['id', 'code'])
            ->map(fn (StoreBin $bin): array => [
                'id' => $bin->id,
                'code' => $bin->code,
            ])
            ->values();

        return response()->json(['data' => $bins]);
    }

    public function store(
        StoreInventoryMovementRequest $request,
        RecordStock $recordStock,
        TransferStock $transferStock,
    ): RedirectResponse {
        if ($request->isTransfer()) {
            $transferStock->handle($request->movementPayload());
        } else {
            $recordStock->handle($request->movementPayload());
        }

        $payload = $request->movementPayload();
        $query = [
            'product' => $payload['product_id'],
        ];

        if ($request->isTransfer()) {
            $query['store'] = $payload['origin_store_id'];
        } else {
            $query['store'] = $payload['store_id'];
        }

        $query['movement'] = $payload['stock_movement_id'];

        if ($request->isTransfer()) {
            if (! empty($payload['origin_store_bin_id'])) {
                $query['bin'] = $payload['origin_store_bin_id'];
            }
        } elseif (! empty($payload['store_bin_id'])) {
            $query['bin'] = $payload['store_bin_id'];
        }

        $rememberedLotId = $this->rememberedLotId($payload);

        if ($rememberedLotId !== null) {
            $query['lot'] = $rememberedLotId;
        }

        return to_route('stocks.inventory.movements', $query)
            ->with('success', __('inventario_movimiento_creado'));
    }

    public function history(Product $product): InertiaResponse
    {
        abort_unless($product->belongsToCurrentCompany(), 404);

        $this->authorize('viewAny', Stock::class);

        return Inertia::render('Inventory/Inventory/History', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
            ],
        ]);
    }

    public function historyTable(
        InventoryHistoryTableRequest $request,
        Product $product,
        TableBuilder $table,
        StockBalance $balance,
    ): JsonResponse {
        abort_unless($product->belongsToCurrentCompany(), 404);

        $this->authorize('viewAny', Stock::class);

        $query = $balance->historyQuery($product);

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

    public function show(Product $product, Store $store, StockBalance $balance): InertiaResponse
    {
        abort_unless($product->belongsToCurrentCompany() && $store->belongsToCurrentCompany(), 404);

        $line = $balance->latestStoreLine($product->id, $store->id);
        abort_if($line === null, 404);

        $this->authorize('view', $line);

        $line->load(['product', 'store.town.province.country', 'unit']);

        return Inertia::render('Inventory/Inventory/Show', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
            ],
            'store' => StoreResource::make($store->load(['town.province.country']))->resolve(),
            'quantity' => $balance->storeBalance($product->id, $store->id) ?? StockBalance::format(0),
            'unit_name' => $line->unit?->name,
            'has_map' => (bool) $store->has_map,
        ]);
    }

    public function showTable(
        InventoryBinTableRequest $request,
        Product $product,
        Store $store,
        TableBuilder $table,
        StockBalance $balance,
    ): JsonResponse {
        abort_unless($product->belongsToCurrentCompany() && $store->belongsToCurrentCompany(), 404);

        $line = $balance->latestStoreLine($product->id, $store->id);
        abort_if($line === null, 404);

        $this->authorize('view', $line);
        abort_unless((bool) $store->has_map, 404);

        $query = $balance->productBinQuery($product, $store);

        if ($request->sorts() === []) {
            $query->orderBy('code');
        }

        return $table->for($query)
            ->searchable(['code'])
            ->filterUsing('quantity', function (Builder $query, string $type, mixed $value): void {
                $query->whereRaw('(quantity + 0) = (? + 0)', [StockBalance::format($value)]);
            })
            ->request($request)
            ->through(InventoryBinResource::class)
            ->json();
    }

    private function resolveDeskProduct(mixed $productId): ?Product
    {
        $id = $this->optionalPositiveInt($productId);

        if ($id === null) {
            return null;
        }

        $product = Product::query()->find($id);
        abort_if($product === null || ! $product->stock_management, 404);

        return $product;
    }

    private function resolveDeskStoreId(mixed $storeId): ?int
    {
        $id = $this->optionalPositiveInt($storeId);

        if ($id === null) {
            return null;
        }

        abort_unless(Store::query()->whereKey($id)->exists(), 404);

        return $id;
    }

    /**
     * @return array{id: int, name: string, ref: string|null, manual_ref: string|null, unit_name: string|null, batch_management: bool}
     */
    private function productOption(Product $product, ?Unit $defaultUnit = null): array
    {
        $product->loadMissing('units');
        $unit = $product->units->isNotEmpty()
            ? $product->baseUnit()
            : ($defaultUnit ?? $this->defaultUnit());

        return [
            'id' => $product->id,
            'name' => $product->name,
            'ref' => $product->ref,
            'manual_ref' => $product->manual_ref,
            'unit_name' => $unit?->name,
            'batch_management' => (bool) $product->batch_management,
        ];
    }

    private function resolveDeskLotId(?Product $product, mixed $lotId): ?int
    {
        $id = $this->optionalPositiveInt($lotId);

        if ($id === null || $product === null || ! $product->batch_management) {
            return null;
        }

        $lot = Lot::query()
            ->whereKey($id)
            ->where('product_id', $product->id)
            ->first();

        return $lot?->id;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function rememberedLotId(array $payload): ?int
    {
        if (! empty($payload['lot_id'])) {
            return (int) $payload['lot_id'];
        }

        $code = isset($payload['new_lot_code']) ? trim((string) $payload['new_lot_code']) : '';

        if ($code === '') {
            return null;
        }

        $lot = Lot::query()
            ->where('product_id', $payload['product_id'])
            ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)])
            ->first();

        return $lot?->id;
    }

    private function defaultUnit(): ?Unit
    {
        return Unit::query()
            ->where('is_default', true)
            ->where('status', UnitStatus::Active)
            ->first();
    }

    /**
     * @return list<array{id: int, acronym: string, name: string, sign: string}>
     */
    private function activeMovementOptions(): array
    {
        return StockMovement::query()
            ->where('status', StockMovementStatus::Active)
            ->orderBy('acronym')
            ->get()
            ->map(fn (StockMovement $movement): array => [
                'id' => $movement->id,
                'acronym' => $movement->acronym,
                'name' => $movement->name,
                'sign' => $movement->sign->value,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, product_name: string|null, movement_name: string|null, quantity: string, store_name: string|null}>
     */
    private function recentMovements(): array
    {
        return Stock::query()
            ->with(['product', 'store', 'movement'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Stock $line): array => [
                'id' => $line->id,
                'product_name' => $line->product?->name,
                'movement_name' => $line->movement?->name,
                'quantity' => StockBalance::signedQty($line),
                'store_name' => $line->store?->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string, has_map: bool, quantity: string}>
     */
    private function productStoreRows(Product $product, StockBalance $balance): array
    {
        $stores = Store::query()
            ->where('status', StoreStatus::Active)
            ->orderBy('name')
            ->get();

        $balances = $balance->storeBalancesForProduct(
            $product->id,
            $stores->pluck('id')->map(fn (mixed $id): int => (int) $id)->all(),
        );

        return $stores
            ->map(function (Store $store) use ($balances): array {
                return [
                    'id' => $store->id,
                    'name' => $store->name,
                    'has_map' => (bool) $store->has_map,
                    'quantity' => $balances[$store->id] ?? StockBalance::format(0),
                ];
            })
            ->values()
            ->all();
    }

    private function optionalPositiveInt(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $id = (int) $value;

        return $id > 0 ? $id : null;
    }
}
