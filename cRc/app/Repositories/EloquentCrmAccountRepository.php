<?php

namespace App\Repositories;

use App\Models\CrmAccount;
use App\Repositories\Contracts\CrmAccountRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentCrmAccountRepository extends EloquentCrmRepository implements CrmAccountRepository
{
    protected array $sortable = ['name', 'city', 'industry', 'created_at'];

    protected function model(): string
    {
        return CrmAccount::class;
    }

    public function __construct()
    {
        // Counts come from the same query (subqueries), never one query per row.
        $this->withCount = ['contacts', 'deals as open_deals_count' => fn ($q) => $q->open()];
    }

    protected function filter(Builder $query, array $filters): void
    {
        $query->when(! empty($filters['industry']), fn ($q) => $q->where('crm_accounts.industry', $filters['industry']))
            ->when(! empty($filters['city']), fn ($q) => $q->where('crm_accounts.city', $filters['city']));
    }

    public function filterValues(): array
    {
        $values = fn (string $column) => $this->query()->whereNotNull($column)->where($column, '!=', '')
            ->distinct()->orderBy($column)->pluck($column)->all();

        return ['industry' => $values('industry'), 'city' => $values('city')];
    }

    public function industries(): Collection
    {
        return collect($this->filterValues()['industry']);
    }

    public function adjacentActive(int $accountId): array
    {
        $account = $this->query()->findOrFail($accountId);
        $previous = $this->query()->active()->where(function (Builder $query) use ($account): void {
            $query->where('created_at', '>', $account->created_at)
                ->orWhere(fn (Builder $query) => $query->where('created_at', $account->created_at)
                    ->where('crm_account_id', '>', $account->crm_account_id));
        })->orderBy('created_at')->orderBy('crm_account_id')->first(['crm_account_id']);
        $next = $this->query()->active()->where(function (Builder $query) use ($account): void {
            $query->where('created_at', '<', $account->created_at)
                ->orWhere(fn (Builder $query) => $query->where('created_at', $account->created_at)
                    ->where('crm_account_id', '<', $account->crm_account_id));
        })->orderByDesc('created_at')->orderByDesc('crm_account_id')->first(['crm_account_id']);

        return [$previous, $next];
    }
}
