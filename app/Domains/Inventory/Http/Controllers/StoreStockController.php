<?php

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Http\Requests\StoreStockTableRequest;
use App\Domains\Inventory\Http\Resources\StoreStockResource;
use App\Domains\Inventory\Models\Store;
use App\Domains\Inventory\Support\StockBalance;
use App\Http\Controllers\Controller;
use App\Support\Table\TableBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class StoreStockController extends Controller
{
    public function table(
        StoreStockTableRequest $request,
        Store $store,
        TableBuilder $table,
        StockBalance $balance,
    ): JsonResponse {
        $this->authorize('view', $store);

        $query = $balance->storeExistenciasQuery($store);

        if ($request->sorts() === []) {
            if ($store->has_map) {
                $query->orderBy('product_name')->orderBy('bin_code');
            } else {
                $query->orderBy('product_name');
            }
        }

        return $table->for($query)
            ->filterUsing('search', function (Builder $query, string $type, mixed $value) use ($store): void {
                $term = '%'.(string) $value.'%';

                if ($store->has_map) {
                    $query->where(function (Builder $inner) use ($term): void {
                        $inner->where('product_name', 'like', $term)
                            ->orWhere('bin_code', 'like', $term);
                    });

                    return;
                }

                $query->where('products.name', 'like', $term);
            })
            ->filterUsing('product_name', function (Builder $query, string $type, mixed $value) use ($store): void {
                $column = $store->has_map ? 'product_name' : 'products.name';
                $query->where($column, 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('bin_code', function (Builder $query, string $type, mixed $value) use ($store): void {
                if (! $store->has_map) {
                    return;
                }

                $query->where('bin_code', 'like', '%'.(string) $value.'%');
            })
            ->filterUsing('quantity', function (Builder $query, string $type, mixed $value) use ($store): void {
                if ($store->has_map) {
                    $query->whereRaw('(quantity + 0) = (? + 0)', [StockBalance::format($value)]);

                    return;
                }

                $query->where('stock_totals.total', '=', StockBalance::format($value));
            })
            ->request($request)
            ->through(StoreStockResource::class)
            ->json();
    }
}
