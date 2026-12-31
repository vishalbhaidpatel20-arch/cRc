<?php

namespace App\Repositories;

use App\Models\CrmLead;
use App\Models\CrmSource;
use App\Models\User;
use App\Repositories\Contracts\CrmLeadRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentCrmLeadRepository extends EloquentRepository implements CrmLeadRepository
{
    protected function model(): string
    {
        return CrmLead::class;
    }

    public function listing(?string $search, ?string $leadStatus, ?int $sourceId, ?int $ownerId, string $active, int $perPage,
        ?string $sortBy = null, string $direction = 'desc'): LengthAwarePaginator
    {
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return $this->query()
            ->with(['source', 'owner'])
            ->search($search)
            ->when(in_array($leadStatus, CrmLead::STATUSES, true), fn ($q) => $q->where('crm_leads.status', $leadStatus))
            ->when($leadStatus === 'converted', fn ($q) => $q->whereNotNull('crm_leads.converted_at'))
            ->when($sourceId !== null, fn ($q) => $q->where('crm_leads.crm_source_id', $sourceId))
            ->when($ownerId !== null, fn ($q) => $q->where('crm_leads.owner_id', $ownerId))
            ->when($active === 'active', fn ($q) => $q->active())
            ->when($active === 'inactive', fn ($q) => $q->inactive())
            ->when(in_array($sortBy, self::SORTS, true) && $sortBy !== 'status', fn ($q) => $q->orderBy('crm_leads.'.$sortBy, $direction))
            ->when($sortBy === 'status', fn ($q) => $q->orderByRaw("FIELD(crm_leads.status, 'new', 'contacted', 'qualified', 'lost') {$direction}"))
            ->orderByDesc('crm_leads.created_at')
            ->orderByDesc('crm_leads.crm_lead_id')
            ->paginate($perPage);
    }

    public function sources(?int $includeId = null): Collection
    {
        return CrmSource::active()
            ->when($includeId !== null, fn ($q) => $q->orWhere('crm_source_id', $includeId))
            ->orderBy('name')
            ->get(['crm_source_id', 'name']);
    }

    public function adjacentActive(int $leadId): array
    {
        $lead = $this->query()->active()->findOrFail($leadId);
        $previous = $this->query()->active()->where(function ($query) use ($lead) {
            $query->where('created_at', '>', $lead->created_at)
                ->orWhere(fn ($query) => $query->where('created_at', $lead->created_at)->where('crm_lead_id', '>', $lead->crm_lead_id));
        })->orderBy('created_at')->orderBy('crm_lead_id')->first(['crm_lead_id']);
        $next = $this->query()->active()->where(function ($query) use ($lead) {
            $query->where('created_at', '<', $lead->created_at)
                ->orWhere(fn ($query) => $query->where('created_at', $lead->created_at)->where('crm_lead_id', '<', $lead->crm_lead_id));
        })->orderByDesc('created_at')->orderByDesc('crm_lead_id')->first(['crm_lead_id']);

        return [$previous, $next];
    }

    public function statusCounts(): array
    {
        $row = $this->query()->active()->selectRaw(
            "COUNT(*) AS `all`, SUM(status = 'new') AS `new`, SUM(status = 'contacted') AS contacted, SUM(status = 'qualified') AS qualified,
             SUM(converted_at IS NOT NULL) AS converted, SUM(status = 'lost') AS lost"
        )->toBase()->first();

        return array_map('intval', (array) $row);
    }

    public function sourceCounts(): Collection
    {
        return $this->query()->active()
            ->leftJoin('crm_sources', 'crm_sources.crm_source_id', '=', 'crm_leads.crm_source_id')
            ->groupBy('crm_sources.name')->orderByDesc('total')->orderBy('crm_sources.name')
            ->selectRaw('crm_sources.name, COUNT(*) AS total')->toBase()->get();
    }

    public function pickList(): Collection
    {
        return $this->query()->active()->whereNull('converted_at')->orderBy('name')->limit(500)->get(['crm_lead_id', 'name']);
    }

    public function owners(): Collection
    {
        return User::active()->orderBy('full_name')->get(['user_id', 'full_name']);   // User's SoftDeletes already hides removed agents
    }

    public function ownerReport(): Collection
    {
        $count = fn (string $status) => "SUM(crm_leads.status = '{$status}')";

        return $this->query()
            ->active()
            ->join('users', 'users.user_id', '=', 'crm_leads.owner_id')
            ->selectRaw('crm_leads.owner_id, users.full_name AS owner_name, COUNT(*) AS total')
            ->selectRaw(implode(', ', array_map(fn ($s) => $count($s)." AS {$s}", CrmLead::STATUSES)))
            ->selectRaw('(SELECT COUNT(*) FROM crm_activities a JOIN crm_leads l ON l.crm_lead_id = a.crm_lead_id
                          WHERE l.owner_id = crm_leads.owner_id AND l.is_active = 1) AS activities')
            ->groupBy('crm_leads.owner_id', 'users.full_name')
            ->orderBy('users.full_name')
            ->toBase()
            ->get()
            ->map(function ($row) {
                foreach (['owner_id', 'total', 'activities', ...CrmLead::STATUSES] as $key) {
                    $row->{$key} = (int) $row->{$key};
                }

                return $row;
            });
    }
}
