<?php

namespace App\Repositories;

use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmLead;
use App\Models\User;
use App\Repositories\Contracts\CrmActivityRepository;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentCrmActivityRepository implements CrmActivityRepository
{
    /** Everything a list row shows, loaded with the page (no query per row). */
    /** owner_id too: CrmActivityPolicy reads it, so no row needs another query for @can. */
    private const WITH = ['user:user_id,full_name,deleted_at', 'lead:crm_lead_id,name,owner_id', 'account:crm_account_id,name,owner_id',
        'contact:crm_contact_id,name,owner_id', 'deal:crm_deal_id,name,owner_id'];

    public function forLead(CrmLead $lead, int $limit = 100): Collection
    {
        return $lead->activities()->with('user')->limit($limit)->get();
    }

    public function forRecord(string $column, int $id, int $limit = 50): Collection
    {
        abort_unless(in_array($column, ['crm_account_id', 'crm_contact_id', 'crm_deal_id'], true), 500);

        return CrmActivity::where($column, $id)->with(self::WITH)
            ->orderByRaw('COALESCE(occurred_at, due_at) DESC')->orderByDesc('crm_activity_id')
            ->limit($limit)->get();
    }

    public function adjacentPlanned(CrmActivity $activity): array
    {
        $query = fn () => CrmActivity::where('kind', $activity->kind)->whereNotNull('due_at');
        $previous = $query()->where(function (Builder $builder) use ($activity): void {
            $builder->where('due_at', '<', $activity->due_at)
                ->orWhere(fn (Builder $builder) => $builder->where('due_at', $activity->due_at)
                    ->where('crm_activity_id', '<', $activity->crm_activity_id));
        })->orderByDesc('due_at')->orderByDesc('crm_activity_id')->first(['crm_activity_id']);
        $next = $query()->where(function (Builder $builder) use ($activity): void {
            $builder->where('due_at', '>', $activity->due_at)
                ->orWhere(fn (Builder $builder) => $builder->where('due_at', $activity->due_at)
                    ->where('crm_activity_id', '>', $activity->crm_activity_id));
        })->orderBy('due_at')->orderBy('crm_activity_id')->first(['crm_activity_id']);

        return [$previous, $next];
    }

    public function log(CrmLead $lead, User $author, array $data): CrmActivity
    {
        return CrmActivity::create([
            'crm_lead_id' => $lead->crm_lead_id,
            'user_id' => $author->user_id,
            'kind' => $data['kind'],
            'body' => $data['body'],
            'status' => 'done',
            'occurred_at' => $data['occurred_at'] ?? now()->utc(),
        ]);
    }

    public function planned(string $kind, array $filters, string $zone, int $perPage): LengthAwarePaginator
    {
        $status = $filters['status'] ?? 'open';
        $today = CarbonImmutable::now($zone)->startOfDay();
        $like = '%'.addcslashes(trim((string) ($filters['q'] ?? '')), '%_\\').'%';

        return CrmActivity::where('crm_activities.kind', $kind)
            ->whereNotNull('crm_activities.due_at')
            ->with(self::WITH)
            ->when(in_array($status, CrmActivity::STATUSES, true), fn ($q) => $q->where('crm_activities.status', $status))
            ->when(trim((string) ($filters['q'] ?? '')) !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like)))
            ->when(! empty($filters['owner_id']), fn ($q) => $q->where('crm_activities.user_id', (int) $filters['owner_id']))
            ->when(($filters['due'] ?? null) === 'overdue', fn ($q) => $q->open()->where('due_at', '<', now()->utc()))
            ->when(($filters['due'] ?? null) === 'today', fn ($q) => $q->whereBetween('due_at', [$today->utc(), $today->endOfDay()->utc()]))
            ->when(($filters['due'] ?? null) === 'week', fn ($q) => $q->whereBetween('due_at', [$today->utc(), $today->addDays(7)->endOfDay()->utc()]))
            ->orderBy('due_at', $status === 'open' ? 'asc' : 'desc')
            ->orderBy('crm_activity_id')
            ->paginate($perPage);
    }

    public function plannedCounts(string $kind): array
    {
        $row = CrmActivity::where('kind', $kind)->whereNotNull('due_at')->selectRaw(
            "COUNT(*) AS `all`, SUM(status = 'open') AS `open`, SUM(status = 'open' AND due_at < ?) AS overdue,
             SUM(status = 'done') AS done, SUM(status = 'cancelled') AS cancelled",
            [now()->utc()->format('Y-m-d H:i:s')]
        )->toBase()->first();

        return array_map('intval', (array) $row);
    }

    public function plannedBetween(int $userId, string $fromUtc, string $toUtc): Collection
    {
        return CrmActivity::where('user_id', $userId)
            ->whereIn('kind', CrmActivity::PLANNED_KINDS)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('due_at', [$fromUtc, $toUtc])
            ->with(self::WITH)
            ->orderBy('due_at')
            ->get();
    }

    public function createPlanned(array $data): CrmActivity
    {
        return CrmActivity::create($data + ['status' => 'open']);
    }

    public function updatePlanned(CrmActivity $activity, array $data): CrmActivity
    {
        abort_unless($activity->isOpen(), 409);

        $moved = isset($data['due_at']) && ! $activity->due_at?->equalTo($data['due_at']);
        $reminder = array_key_exists('remind_minutes', $data) && $data['remind_minutes'] !== $activity->remind_minutes;
        if ($moved || $reminder) {
            $data['reminded_at'] = null;   // re-arm
        }

        $activity->update($data);

        return $activity;
    }

    public function finish(CrmActivity $activity, string $status, ?string $outcome = null, ?string $notes = null): CrmActivity
    {
        DB::transaction(function () use ($activity, $status, $outcome, $notes) {
            // Only an open item changes, once: a second click (or a second tab) finds it already finished.
            $changed = CrmActivity::whereKey($activity->crm_activity_id)->where('status', 'open')->update(array_filter([
                'status' => $status,
                'outcome' => $activity->kind === 'call' && $status === 'done' ? $outcome : null,
                'occurred_at' => now()->utc(),
                'body' => $notes !== null && $notes !== '' ? trim(($activity->body ? $activity->body."\n" : '').$notes) : null,
            ], fn ($v) => $v !== null));

            if ($changed && $status === 'done' && $activity->crm_contact_id && in_array($activity->kind, ['call', 'meeting'], true)) {
                CrmContact::whereKey($activity->crm_contact_id)->update(['last_contacted_at' => now()->utc()]);
            }
        });

        return $activity->refresh();
    }
}
