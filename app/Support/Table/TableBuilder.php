<?php

namespace App\Support\Table;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator as ConcretePaginator;
use Illuminate\Support\Collection;

/**
 * Aplica sort/filter/paginación whitelistados sobre un query tenant-scoped.
 */
class TableBuilder
{
    /** @var Builder<covariant Model>|null */
    private ?Builder $query = null;

    /** @var list<string> */
    private array $searchable = [];

    /**
     * Handlers por field whitelistado (p. ej. columnas de relación).
     *
     * @var array<string, callable(Builder<covariant Model>, string, mixed): void>
     */
    private array $filterHandlers = [];

    private ?TableRequest $request = null;

    /** @var class-string<JsonResource>|null */
    private ?string $resource = null;

    /**
     * @param  Builder<covariant Model>  $query
     */
    public function for(Builder $query): self
    {
        $this->query = $query;

        return $this;
    }

    /**
     * @param  list<string>  $columns
     */
    public function searchable(array $columns): self
    {
        $this->searchable = $columns;

        return $this;
    }

    /**
     * @param  callable(Builder<covariant Model>, string, mixed): void  $handler
     */
    public function filterUsing(string $field, callable $handler): self
    {
        $this->filterHandlers[$field] = $handler;

        return $this;
    }

    public function request(TableRequest $request): self
    {
        $this->request = $request;

        return $this;
    }

    /**
     * @param  class-string<JsonResource>  $resource
     */
    public function through(string $resource): self
    {
        $this->resource = $resource;

        return $this;
    }

    public function json(): JsonResponse
    {
        if ($this->request !== null && $this->request->wantsIdsOnly()) {
            return $this->idsOnlyJson();
        }

        $paginator = $this->paginate();
        $items = $paginator->items();

        if ($this->resource !== null) {
            $data = $this->resource::collection(collect($items))->resolve();
        } else {
            $data = collect($items)
                ->map(static fn (Model $item): array => $item->toArray())
                ->all();
        }

        return response()->json([
            'data' => $data,
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ]);
    }

    /**
     * Ids de todas las filas que coinciden con filtros/sort actuales (cap export).
     */
    public function idsOnlyJson(): JsonResponse
    {
        if ($this->request === null || $this->query === null) {
            throw new \RuntimeException('TableBuilder requires for() and request().');
        }

        $max = TableRequest::EXPORT_MAX_ROWS;

        $this->applyFilters();
        $this->applySorts();

        $count = (clone $this->query)->count();

        if ($count > $max) {
            abort(422, __('exportacion_limite_filas', ['max' => $max]));
        }

        $key = $this->query->getModel()->getKeyName();
        /** @var list<int|string> $ids */
        $ids = $this->query->limit($max)->pluck($key)->all();

        return response()->json([
            'ids' => $ids,
            'total' => $count,
        ]);
    }

    /**
     * Filtra/ordena sin paginación UI. Aborta 422 si supera el cap de export.
     *
     * @return Collection<int, Model>
     */
    public function forExport(?int $maxRows = null): Collection
    {
        if ($this->request === null || $this->query === null) {
            throw new \RuntimeException('TableBuilder requires for() and request().');
        }

        $max = $maxRows ?? TableRequest::EXPORT_MAX_ROWS;

        $this->applyFilters();
        $this->applySorts();

        $count = (clone $this->query)->count();

        if ($count > $max) {
            abort(422, __('exportacion_limite_filas', ['max' => $max]));
        }

        return $this->query->limit($max)->get();
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    public function paginate(): LengthAwarePaginator
    {
        if ($this->request === null || $this->query === null) {
            throw new \RuntimeException('TableBuilder requires for() and request().');
        }

        $this->applyFilters();
        $this->applySorts();

        /** @var ConcretePaginator<int, Model> $paginator */
        $paginator = $this->query->paginate(
            perPage: $this->request->size(),
            page: $this->request->page(),
        );

        return $paginator;
    }

    private function applyFilters(): void
    {
        if ($this->request === null || $this->query === null) {
            return;
        }

        foreach ($this->request->filters() as $filter) {
            $field = $filter['field'];
            $type = $filter['type'];
            $value = $filter['value'] ?? null;

            if ($field === 'search' && $this->searchable !== []) {
                $this->query->where(function (Builder $q) use ($value): void {
                    foreach ($this->searchable as $column) {
                        $q->orWhere($column, 'like', '%'.(string) $value.'%');
                    }
                });

                continue;
            }

            if (isset($this->filterHandlers[$field])) {
                ($this->filterHandlers[$field])($this->query, $type, $value);

                continue;
            }

            match ($type) {
                '=', 'eq' => $this->query->where($field, '=', $value),
                '!=', 'neq' => $this->query->where($field, '!=', $value),
                'like' => $this->query->where($field, 'like', '%'.(string) $value.'%'),
                'in' => $this->query->whereIn($field, (array) $value),
                'date_between' => $this->applyDateBetween($field, $value),
                default => null,
            };
        }
    }

    /**
     * Rango por día de calendario (date/datetime). Extremos abiertos permitidos.
     * Value: array{from?: ?string, to?: ?string} ISO yyyy-MM-dd.
     */
    private function applyDateBetween(string $field, mixed $value): void
    {
        if ($this->query === null || ! is_array($value)) {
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
            $this->query->whereDate($field, '>=', $from);
        }

        if ($to !== null) {
            $this->query->whereDate($field, '<=', $to);
        }
    }

    private function applySorts(): void
    {
        if ($this->request === null || $this->query === null) {
            return;
        }

        foreach ($this->request->sorts() as $sort) {
            $this->query->orderBy($sort['field'], $sort['dir']);
        }
    }
}
