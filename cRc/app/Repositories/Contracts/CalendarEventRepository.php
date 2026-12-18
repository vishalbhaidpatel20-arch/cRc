<?php

namespace App\Repositories\Contracts;

use App\Models\CalendarEvent;
use Illuminate\Support\Collection;

/**
 * Plans are private to their owner: every read here takes the owner's user id, so a caller cannot
 * list someone else's plans by accident. Checking that a plan in the URL belongs to the signed-in
 * user stays in the controller (a 404 for anyone else, admins included).
 */
interface CalendarEventRepository extends Repository
{
    /** One user's plans that start between two UTC instants ("Y-m-d H:i:s"), earliest first; optionally only one desk's (support or crm). */
    public function forUserBetween(int $userId, string $fromUtc, string $toUtc, ?string $module = null): Collection;

    /** Ticks a plan off, or puts it back on the plan. */
    public function toggleDone(CalendarEvent $event): CalendarEvent;

    public function delete(CalendarEvent $event): void;
}
