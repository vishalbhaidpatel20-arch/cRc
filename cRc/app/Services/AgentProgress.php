<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The admin's daily check of the team ("Team progress"): for one day, what each active agent planned, finished and logged,
 * and what is overdue right now. Admin-only report code (system code like the jobs): it reads the tables directly, so the
 * agent visibility scopes do not apply, and it must only ever be reached through the admin route.
 *
 * "Planned for the day" = tickets assigned to the agent that are DUE that day + follow-ups DUE that day. An item counts as
 * completed when the ticket is resolved / the follow-up is done. The day is the admin's own clock (zone), stored times are UTC.
 */
class AgentProgress
{
    public const GOOD = 'good';

    public const ATTENTION = 'attention';

    public const IDLE = 'idle';

    public const FREE = 'free';

    /** @return Collection<int, object> One row per active agent, needing attention first, then idle, then the rest by name. */
    public function forDay(CarbonImmutable $day, string $zone): Collection
    {
        $startLocal = $day->setTimezone($zone)->startOfDay();
        $start = $startLocal->utc()->format('Y-m-d H:i:s');
        $end = $startLocal->addDay()->utc()->format('Y-m-d H:i:s');
        $date = $startLocal->format('Y-m-d');
        $isToday = $date === CarbonImmutable::now($zone)->format('Y-m-d');
        $todayLocal = CarbonImmutable::now($zone)->format('Y-m-d');
        $now = now()->format('Y-m-d H:i:s');

        $agents = User::query()->where('role', User::ROLE_AGENT)->active()->orderBy('full_name')->get(['user_id', 'full_name']);

        $received = DB::table('ticket_assignments')->whereBetween('assigned_at', [$start, $this->before($end)])
            ->whereNotNull('to_user')->groupBy('to_user')->selectRaw('to_user AS uid, COUNT(*) AS n')->pluck('n', 'uid');
        $resolved = DB::table('tickets')->where('status', 'resolved')
            ->whereRaw('COALESCE(resolved_at, updated_at) >= ? AND COALESCE(resolved_at, updated_at) < ?', [$start, $end])
            ->groupBy('assigned_to')->selectRaw('assigned_to AS uid, COUNT(*) AS n')->pluck('n', 'uid');
        $conversations = DB::table('interactions')->where('interaction_at', '>=', $start)->where('interaction_at', '<', $end)
            ->groupBy('user_id')->selectRaw('user_id AS uid, COUNT(*) AS n')->pluck('n', 'uid');
        $followUpsDone = DB::table('follow_ups')->where('status', 'done')->where('completed_at', '>=', $start)->where('completed_at', '<', $end)
            ->groupBy('assigned_to')->selectRaw('assigned_to AS uid, COUNT(*) AS n')->pluck('n', 'uid');

        $dueTickets = DB::table('tickets')->where('due_at', '>=', $start)->where('due_at', '<', $end)->whereNotNull('assigned_to')
            ->groupBy('assigned_to')->selectRaw("assigned_to AS uid, COUNT(*) AS total, SUM(status = 'resolved') AS done")->get()->keyBy('uid');
        $dueFollowUps = DB::table('follow_ups')->where('due_date', $date)->where('status', '!=', 'cancelled')
            ->groupBy('assigned_to')->selectRaw("assigned_to AS uid, COUNT(*) AS total, SUM(status = 'done') AS done")->get()->keyBy('uid');

        $open = DB::table('tickets')->where('status', '!=', 'resolved')->whereNotNull('assigned_to')
            ->groupBy('assigned_to')->selectRaw('assigned_to AS uid, COUNT(*) AS n, SUM(due_at < ?) AS late', [$now])->get()->keyBy('uid');
        $lateFollowUps = DB::table('follow_ups')->where('status', 'pending')->where('due_date', '<', $todayLocal)
            ->groupBy('assigned_to')->selectRaw('assigned_to AS uid, COUNT(*) AS n')->pluck('n', 'uid');
        $lastSeen = DB::table('interactions')->groupBy('user_id')->selectRaw('user_id AS uid, MAX(interaction_at) AS at')->pluck('at', 'uid');

        $rows = $agents->map(function (User $a) use ($received, $resolved, $conversations, $followUpsDone, $dueTickets, $dueFollowUps, $open, $lateFollowUps, $lastSeen, $isToday) {
            $id = $a->user_id;
            $planned = (int) ($dueTickets[$id]->total ?? 0) + (int) ($dueFollowUps[$id]->total ?? 0);
            $planDone = (int) ($dueTickets[$id]->done ?? 0) + (int) ($dueFollowUps[$id]->done ?? 0);

            $row = (object) [
                'agent' => $a,
                'received' => (int) ($received[$id] ?? 0),
                'resolved' => (int) ($resolved[$id] ?? 0),
                'conversations' => (int) ($conversations[$id] ?? 0),
                'followups_done' => (int) ($followUpsDone[$id] ?? 0),
                'planned' => $planned,
                'plan_done' => $planDone,
                'plan_percent' => $planned > 0 ? (int) round($planDone / $planned * 100) : null,
                'open' => (int) ($open[$id]->n ?? 0),
                'overdue_tickets' => (int) ($open[$id]->late ?? 0),
                'overdue_followups' => (int) ($lateFollowUps[$id] ?? 0),
                'last_conversation' => $lastSeen[$id] ?? null,
            ];
            $row->activity = $row->resolved + $row->conversations + $row->followups_done;
            [$row->verdict, $row->reason] = $this->verdict($row, $isToday);

            return $row;
        });

        $rank = [self::ATTENTION => 0, self::IDLE => 1, self::GOOD => 2, self::FREE => 3];

        return $rows->sort(fn ($a, $b) => [$rank[$a->verdict], $a->agent->full_name] <=> [$rank[$b->verdict], $b->agent->full_name])->values();
    }

    /** Is this agent doing well on that day, and why (one short sentence the admin can read at a glance). */
    private function verdict(object $r, bool $isToday): array
    {
        $late = [];
        if ($isToday && $r->overdue_tickets > 0) {
            $late[] = $r->overdue_tickets.' overdue '.($r->overdue_tickets === 1 ? 'ticket' : 'tickets');
        }
        if ($isToday && $r->overdue_followups > 0) {
            $late[] = $r->overdue_followups.' overdue '.($r->overdue_followups === 1 ? 'follow-up' : 'follow-ups');
        }
        if ($late) {
            return [self::ATTENTION, implode(' and ', $late)];
        }
        if (! $isToday && $r->planned > $r->plan_done) {
            $left = $r->planned - $r->plan_done;

            return [self::ATTENTION, $left.' of '.$r->planned.' planned '.($left === 1 ? 'item was' : 'items were').' not completed'];
        }
        if ($r->open > 0 && $r->activity === 0) {
            return [self::IDLE, 'No activity logged, '.$r->open.' open '.($r->open === 1 ? 'ticket' : 'tickets')];
        }
        if ($r->open === 0 && $r->activity === 0 && $r->planned === 0) {
            return [self::FREE, 'Nothing assigned'];
        }

        return [self::GOOD, $r->planned > 0 && $r->plan_done === $r->planned ? 'All planned work completed' : 'On track'];
    }

    /** The last second before $end, because BETWEEN is inclusive. */
    private function before(string $end): string
    {
        return CarbonImmutable::parse($end, 'UTC')->subSecond()->format('Y-m-d H:i:s');
    }
}
