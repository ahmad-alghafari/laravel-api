<?php

declare(strict_types=1);

namespace App\Traits;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Provides standardized server-side DataTables query orchestration
 * for Eloquent builders, enforcing strict column allow-listing,
 * relation-aware filtering, and deterministic pagination.
 */
trait HasDataTable
{
    /**
     * Execute a server-side DataTables pipeline against the given Eloquent query.
     *
     * @param  Builder              $query             Base query scope (eager loads, tenant constraints, etc.).
     * @param  Request              $request           Incoming HTTP request containing DataTables payload.
     * @param  array<int, string>   $searchableColumns Allow-listed columns for search (supports dot-notation relations).
     * @param  array<int, string>   $sortableColumns   Allow-listed columns permitted for ORDER BY clauses.
     * @param  Closure|null         $customFilters     Domain-specific filter callback: fn(Builder $q, Request $r): void.
     * @param  Closure|string|null  $transformer       Row mapper closure or JsonResource FQCN.
     * @param  array{column: string, dir: string} $defaultOrder Fallback ordering specification.
     * @param  int                  $maxLength         Upper bound for page size to prevent memory exhaustion.
     * @return JsonResponse
     */
    protected function handleDataTable(
        Builder $query,
        Request $request,
        array $searchableColumns = [],
        array $sortableColumns = ['id'],
        ?Closure $customFilters = null,
        Closure|string|null $transformer = null,
        array $defaultOrder = ['column' => 'id', 'dir' => 'desc'],
        int $maxLength = 500
    ): JsonResponse {
        $draw        = max(1, (int) $request->input('draw', 1));
        $start       = max(0, (int) $request->input('start', 0));
        $length      = $this->resolvePageLength((int) $request->input('length', 10), $maxLength);
        $searchValue = trim((string) $request->input('search.value', ''));

        // Capture baseline count prior to user-supplied filters and search predicates
        $recordsTotal = (clone $query)->toBase()->getCountForPagination();

        if ($customFilters !== null) {
            $customFilters($query, $request);
        }

        $this->applyGlobalSearch($query, $searchableColumns, $searchValue);
        $this->applyColumnFilters($query, $request, $searchableColumns);

        $recordsFiltered = (clone $query)->toBase()->getCountForPagination();

        $this->applySorting($query, $request, $sortableColumns, $defaultOrder);

        if ($length > 0) {
            $query->skip($start)->take($length);
        }

        $data = $this->transformCollection($query->get(), $transformer);

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /**
     * Clamp requested page size within safe operational boundaries.
     */
    private function resolvePageLength(int $requestedLength, int $maxLength): int
    {
        if ($requestedLength < 0 || $requestedLength > $maxLength) {
            return $maxLength;
        }

        return $requestedLength;
    }

    /**
     * Apply global search term across all allow-listed columns and nested relations.
     *
     * @param  array<int, string>  $searchableColumns
     */
    private function applyGlobalSearch(Builder $query, array $searchableColumns, string $searchValue): void
    {
        if ($searchValue === '' || $searchableColumns === []) {
            return;
        }

        $query->where(function (Builder $scopedQuery) use ($searchableColumns, $searchValue): void {
            foreach ($searchableColumns as $column) {
                $this->appendSearchPredicate($scopedQuery, $column, $searchValue);
            }
        });
    }

    /**
     * Apply individual column-level search predicates when provided in the payload.
     *
     * @param  array<int, string>  $searchableColumns
     */
    private function applyColumnFilters(Builder $query, Request $request, array $searchableColumns): void
    {
        $columns = $request->input('columns', []);

        if (!is_array($columns)) {
            return;
        }

        foreach ($columns as $columnMeta) {
            $term = trim((string) ($columnMeta['search']['value'] ?? ''));
            $name = $columnMeta['name'] ?? $columnMeta['data'] ?? null;

            if ($term === '' || !is_string($name) || !in_array($name, $searchableColumns, true)) {
                continue;
            }

            $query->where(function (Builder $scopedQuery) use ($name, $term): void {
                $this->appendSearchPredicate($scopedQuery, $name, $term);
            });
        }
    }

    /**
     * Append a LIKE predicate for either a direct column or a dot-notated Eloquent relation.
     */
    private function appendSearchPredicate(Builder $query, string $column, string $term): void
    {
        if (!str_contains($column, '.')) {
            $query->orWhere($column, 'LIKE', "%{$term}%");
            return;
        }

        $segments     = explode('.', $column);
        $targetColumn = array_pop($segments);
        $relationPath = implode('.', $segments);

        $query->orWhereHas($relationPath, function (Builder $relationQuery) use ($targetColumn, $term): void {
            $relationQuery->where($targetColumn, 'LIKE', "%{$term}%");
        });
    }

    /**
     * Apply deterministic sorting validated against the sortable column allow-list.
     *
     * @param  array<int, string>  $sortableColumns
     * @param  array{column: string, dir: string}  $defaultOrder
     */
    private function applySorting(
        Builder $query,
        Request $request,
        array $sortableColumns,
        array $defaultOrder
    ): void {
        $columns    = $request->input('columns', []);
        $orderIndex = $request->input('order.0.column');
        $direction  = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($orderIndex !== null && is_array($columns) && isset($columns[$orderIndex])) {
            $targetColumn = $columns[$orderIndex]['name'] ?? $columns[$orderIndex]['data'] ?? null;

            if (is_string($targetColumn) && in_array($targetColumn, $sortableColumns, true)) {
                $query->orderBy($targetColumn, $direction);
                return;
            }
        }

        if (!empty($defaultOrder['column'])) {
            $fallbackDirection = strtolower($defaultOrder['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
            $query->orderBy($defaultOrder['column'], $fallbackDirection);
        }
    }

    /**
     * Map the resulting Eloquent collection using a Closure or a JsonResource class.
     */
    private function transformCollection(Collection $results, Closure|string|null $transformer): mixed
    {
        if ($transformer instanceof Closure) {
            return $results->map($transformer)->values();
        }

        if (is_string($transformer) && is_subclass_of($transformer, JsonResource::class)) {
            return $transformer::collection($results)->resolve();
        }

        return $results;
    }
}