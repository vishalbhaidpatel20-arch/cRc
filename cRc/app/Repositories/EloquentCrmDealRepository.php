<?php

namespace App\Repositories;

use App\Models\CrmDeal;
use App\Repositories\Contracts\CrmDealRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentCrmDealRepository extends EloquentCrmRepository implements CrmDealRepository
{
    protected array $with = ['owner', 'account', 'contact'];

    protected array $sortable = ['expected_close', 'name', 'amount', 'chance', 'stage', 'created_at'];

    protected function model(): string
    {
        return CrmDeal::class;
    }

    protected function filter(Builder $query, array $filters): void
    {
        $query->when(in_array($filters['stage'] ?? null, CrmDeal::STAGES, true), fn ($q) => $q->where('crm_deals.stage', $filters['stage']))
            ->when(($filters['stage'] ?? null) === 'open', fn ($q) => $q->open())
            ->when(! empty($filters['account_id']), fn ($q) => $q->where('crm_deals.crm_account_id', (int) $filters['account_id']))
            ->when(! empty($filters['contact_id']), fn ($q) => $q->where('crm_deals.crm_contact_id', (int) $filters['contact_id']))
            ->when(($filters['closing'] ?? null) === 'month', fn ($q) => $q->open()
                ->whereBetween('crm_deals.expected_close', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]));
    }

    public function pipeline(): array
    {
        // One grouped query for every stage.
        $rows = $this->query()->active()
            ->selectRaw('stage, COUNT(*) AS n, COALESCE(SUM(amount), 0) AS amount, COALESCE(SUM(amount * chance / 100), 0) AS weighted')
            ->groupBy('stage')->toBase()->get()->keyBy('stage');

        $stages = [];
        foreach (CrmDeal::OPEN_STAGES as $stage) {
            $row = $rows[$stage] ?? null;
            $stages[$stage] = ['count' => (int) ($row->n ?? 0), 'amount' => (float) ($row->amount ?? 0), 'weighted' => round((float) ($row->weighted ?? 0), 2)];
        }
        $won = (int) ($rows['won']->n ?? 0);
        $lost = (int) ($rows['lost']->n ?? 0);

        return ['stages' => $stages, 'won' => $won, 'lost' => $lost, 'win_rate' => $won + $lost > 0 ? (int) round($won * 100 / ($won + $lost)) : null];
    }

    public function board(): Collection
    {
        $deals = $this->query()->active()->open()->with(['account:crm_account_id,name', 'owner:user_id,full_name'])
            ->orderBy('expected_close')->orderBy('name')->limit(300)->get()->groupBy('stage');

        return collect(CrmDeal::OPEN_STAGES)->mapWithKeys(fn ($s) => [$s => $deals[$s] ?? collect()]);
    }

    public function adjacentActive(int $dealId): array
    {
        $deal = $this->query()->findOrFail($dealId);
        $previous = $this->query()->active()->where(function (Builder $query) use ($deal): void {
            $query->where('created_at', '>', $deal->created_at)
                ->orWhere(fn (Builder $query) => $query->where('created_at', $deal->created_at)
                    ->where('crm_deal_id', '>', $deal->crm_deal_id));
        })->orderBy('created_at')->orderBy('crm_deal_id')->first(['crm_deal_id']);
        $next = $this->query()->active()->where(function (Builder $query) use ($deal): void {
            $query->where('created_at', '<', $deal->created_at)
                ->orWhere(fn (Builder $query) => $query->where('created_at', $deal->created_at)
                    ->where('crm_deal_id', '<', $deal->crm_deal_id));
        })->orderByDesc('created_at')->orderByDesc('crm_deal_id')->first(['crm_deal_id']);

        return [$previous, $next];
    }
}
