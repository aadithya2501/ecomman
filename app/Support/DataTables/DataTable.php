<?php

namespace App\Support\DataTables;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Server side of a jQuery DataTable: search, sort and paging done in SQL on a
 * query the caller has already limited (shop scope, filters). Columns are
 * declared here, in display order; the browser only sends column indexes, so
 * nothing outside this list can be sorted or searched.
 *
 * $columns: key => ['render' => fn ($row): string (escaped HTML), 'sort' => sql column or null, 'search' => bool]
 */
final class DataTable
{
    public const PAGE = 50;

    public const MAX_PAGE = 100;

    /** @var array{0: string, 1: string}|null column key and direction used when the browser asks for none */
    private ?array $defaultOrder = null;

    /** @param  array<string, array{render: Closure, sort?: mixed, search?: bool}>  $columns */
    public function __construct(private Builder $query, private array $columns, private array $searchColumns = []) {}

    /** Order used for the first page and whenever the request names no sortable column. */
    public function defaultOrder(string $key, string $direction = 'asc'): self
    {
        $this->defaultOrder = [$key, $direction === 'desc' ? 'desc' : 'asc'];

        return $this;
    }

    /** @param  array<string, array{render: Closure, sort?: ?string}>  $columns  @param list<string> $searchColumns SQL columns matched by the search box */
    public static function of(Builder $query, array $columns, array $searchColumns = []): self
    {
        return new self($query, $columns, $searchColumns);
    }

    public function respond(Request $request): JsonResponse
    {
        return response()->json(['draw' => (int) $request->input('draw'), ...$this->page($request)]);
    }

    /** @return array{recordsTotal: int, recordsFiltered: int, data: list<array<string, string>>} */
    public function page(Request $request): array
    {
        $query = clone $this->query;
        $total = (clone $query)->toBase()->getCountForPagination();

        $raw = $request->input('search');
        $value = is_array($raw) ? ($raw['value'] ?? '') : '';
        $search = is_string($value) ? trim($value) : '';   // a crafted search[value][] is ignored
        if ($search !== '' && $this->searchColumns !== []) {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->where(function (Builder $w) use ($like) {
                foreach ($this->searchColumns as $column) {
                    $w->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$like]);
                }
            });
        }
        $filtered = (clone $query)->toBase()->getCountForPagination();

        $this->applyOrder($query, $request);

        $start = max(0, (int) filter_var($request->input('start'), FILTER_VALIDATE_INT, ['options' => ['default' => 0]]));
        $length = (int) filter_var($request->input('length'), FILTER_VALIDATE_INT, ['options' => ['default' => self::PAGE]]);
        $length = $length < 1 ? self::PAGE : min($length, self::MAX_PAGE);

        $rows = $query->skip($start)->take($length)->get()->map(fn ($row) => array_map(
            fn (array $column) => (string) ($column['render'])($row),
            $this->columns,
        ));

        return ['recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $rows->values()->all()];
    }

    private function applyOrder(Builder $query, Request $request): void
    {
        $keys = array_keys($this->columns);
        $orders = array_slice(is_array($request->input('order')) ? $request->input('order') : [], 0, 2);
        $applied = false;

        foreach ($orders as $order) {
            if (! is_array($order)) {
                continue;
            }
            $index = is_scalar($order['column'] ?? null) ? filter_var($order['column'], FILTER_VALIDATE_INT) : false;
            $key = $index === false ? null : ($keys[$index] ?? null);
            $sql = $key ? ($this->columns[$key]['sort'] ?? null) : null;
            if ($sql === null) {
                continue;
            }
            if (! $applied) {
                $query->reorder();
                $applied = true;
            }
            $dir = $order['dir'] ?? '';
            $query->orderBy($sql, is_string($dir) && strtolower($dir) === 'desc' ? 'desc' : 'asc');
        }

        $tieBreak = 'asc';
        if (! $applied && $this->defaultOrder !== null) {
            [$key, $direction] = $this->defaultOrder;
            $query->reorder()->orderBy($this->columns[$key]['sort'], $direction);
            $tieBreak = $direction;
        }

        // A stable final order so paging never repeats or skips a row.
        $query->orderBy($query->getModel()->getQualifiedKeyName(), $tieBreak);
    }

    /** Column titles/flags for the browser (data-columns). */
    public function columnsForBrowser(array $titles): array
    {
        return collect(array_keys($this->columns))->map(fn (string $key) => [
            'data' => $key,
            'title' => $titles[$key] ?? '',
            'orderable' => ($this->columns[$key]['sort'] ?? null) !== null,
            'className' => $this->columns[$key]['class'] ?? '',
        ])->all();
    }
}
