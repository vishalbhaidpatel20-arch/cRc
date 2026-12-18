<?php

namespace App\Repositories;

use App\Repositories\Contracts\CrmListing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shared list logic for CRM records: search, owner, active flag, whitelisted sorting, eager loading and counts done in
 * the same query (no N+1). A module repository only names its relations and adds its own filters in filter().
 */
abstract class EloquentCrmRepository extends EloquentRepository implements CrmListing
{
    /** Relations loaded with every list row. @var list<string> */
    protected array $with = ['owner'];

    /** Counts added to every list row (key => closure or plain relation name). @var array<int|string, mixed> */
    protected array $withCount = [];

    /** Sortable columns; the first one is the default. @var list<string> */
    protected array $sortable = ['name', 'created_at'];

    protected string $defaultDirection = 'asc';

    /** Module-specific filters (documented on the module's interface). */
    protected function filter(Builder $query, array $filters): void {}

    public function sorts(): array
    {
        return $this->sortable;
    }

    public function listing(array $filters, int $perPage): LengthAwarePaginator
    {
        $table = $this->table();
        $active = $filters['active'] ?? 'active';
        $sort = in_array($filters['sort'] ?? null, $this->sortable, true) ? $filters['sort'] : $this->sortable[0];
        $direction = in_array($filters['direction'] ?? null, ['asc', 'desc'], true)
            ? $filters['direction']
            : (isset($filters['sort']) ? 'asc' : $this->defaultDirection);

        $query = $this->query()
            ->with($this->with)
            ->withCount($this->withCount)
            ->search($filters['q'] ?? null)
            ->when(! empty($filters['owner_id']), fn ($q) => $q->where($table.'.owner_id', (int) $filters['owner_id']))
            ->when($active === 'active', fn ($q) => $q->active())
            ->when($active === 'inactive', fn ($q) => $q->inactive());

        $this->filter($query, $filters);

        return $query->orderBy($table.'.'.$sort, $direction)
            ->orderByDesc($table.'.'.$this->primaryKey())
            ->paginate($perPage);
    }

    public function pickList(?int $includeId = null): Collection
    {
        $key = $this->primaryKey();

        return $this->query()
            ->where(fn ($q) => $q->active()->when($includeId, fn ($o) => $o->orWhere($this->table().'.'.$key, $includeId)))
            ->orderBy('name')
            ->limit(500)
            ->get([$key, 'name']);
    }

    protected function table(): string
    {
        return (new ($this->model()))->getTable();
    }

    protected function primaryKey(): string
    {
        return (new ($this->model()))->getKeyName();
    }
}
