<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * The header bell, on every page: the signed-in user's notifications from BOTH desks in one list, newest first. Support
 * desk ones are blue, CRM ones are pink (the `module` of each item). The full lists (/notifications and
 * /crm/notifications) stay per desk; only the bell and its pop-up mix them.
 */
class Bell
{
    /** @return Collection<int, DatabaseNotification> */
    public static function latest(User $user, int $limit = 8): Collection
    {
        return $user->notifications()->latest()->latest('id')->limit($limit)->get();
    }

    public static function unread(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    public static function newestUnread(User $user): ?DatabaseNotification
    {
        return $user->unreadNotifications()->latest()->latest('id')->first();
    }

    /** @return array{text: string, detail: ?string, tag: string, kind: string, module: string, open: string} */
    public static function present(DatabaseNotification $n, array $visibleTickets = []): array
    {
        if (in_array($n->type, CrmNotifications::TYPES, true)) {
            return CrmNotifications::present($n) + ['module' => 'crm', 'open' => route('crm.notifications.open', $n->id)];
        }

        return NotificationPresenter::present($n, isset($visibleTickets[$n->data['ticket_id'] ?? 0]))
            + ['module' => 'support', 'open' => route('notifications.open', $n->id)];
    }

    /** What both feeds (polled by public/js/notifications.js) reply with. */
    public static function payload(User $user): array
    {
        $latest = self::latest($user);
        $newest = self::newestUnread($user);
        $visible = $newest ? NotificationPresenter::visibleTicketIds([$newest]) : [];
        $p = $newest ? self::present($newest, $visible) : null;

        return [
            'unread' => self::unread($user),
            'newest_unread_id' => $newest?->id,
            'newest_unread_text' => $p['text'] ?? null,
            'newest_unread_kind' => $p['kind'] ?? null,
            'newest_unread_module' => $p['module'] ?? null,
            'newest_unread_url' => $p['open'] ?? null,
            'newest_unread_age' => $newest ? max(0, (int) $newest->created_at->diffInSeconds(now(), true)) : null,
            'html' => view('partials.notification-items', ['items' => $latest])->render(),
        ];
    }
}
