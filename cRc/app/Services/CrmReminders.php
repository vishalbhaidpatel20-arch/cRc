<?php

namespace App\Services;

use App\Models\CrmActivity;
use App\Models\User;
use App\Notifications\Crm\CrmActivityReminder;

/**
 * Sends "due soon" reminders for open CRM tasks, meetings and calls whose reminder time has arrived. Called from the
 * CRM bell's poll and from the every-minute `crc:send-reminders` command. Each item is reminded at most once.
 */
class CrmReminders
{
    private const STALE_HOURS = 6;

    public function sendDue(?User $only = null): int
    {
        $sent = 0;
        $now = now()->utc();

        // System code: every user's due items, whoever is signed in.
        $due = CrmActivity::withoutGlobalScopes()
            ->where('status', 'open')
            ->whereNotNull('remind_minutes')
            ->whereNull('reminded_at')
            ->whereNotNull('due_at')
            ->whereRaw('DATE_SUB(due_at, INTERVAL remind_minutes MINUTE) <= ?', [$now->format('Y-m-d H:i:s')])
            ->when($only, fn ($q) => $q->where('user_id', $only->user_id))
            ->with('user')
            ->orderBy('due_at')
            ->limit(200)
            ->get();

        foreach ($due as $activity) {
            $claimed = CrmActivity::withoutGlobalScopes()->whereKey($activity->crm_activity_id)->whereNull('reminded_at')->update(['reminded_at' => $now]);
            if (! $claimed || $activity->due_at->lt($now->copy()->subHours(self::STALE_HOURS)) || ! $activity->user?->is_active || $activity->user->trashed()) {
                continue;
            }

            $activity->user->notify(new CrmActivityReminder([
                'activity_id' => $activity->crm_activity_id,
                'kind' => $activity->kind,
                'title' => (string) $activity->title,
                'due_at' => $activity->due_at->copy()->utc()->toIso8601String(),
            ]));
            $sent++;
        }

        return $sent;
    }
}
