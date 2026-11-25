<?php

namespace App\Repositories;

use App\Models\CalendarEvent;
use App\Repositories\Contracts\CalendarEventRepository;
use Illuminate\Support\Collection;

class EloquentCalendarEventRepository extends EloquentRepository implements CalendarEventRepository
{
    protected function model(): string
    {
        return CalendarEvent::class;
    }

    public function forUserBetween(int $userId, string $fromUtc, string $toUtc): Collection
    {
        return $this->query()->where('user_id', $userId)
            ->whereBetween('start_at', [$fromUtc, $toUtc])
            ->orderBy('start_at')->get();
    }

    public function toggleDone(CalendarEvent $event): CalendarEvent
    {
        $event->update(['status' => $event->isDone() ? 'planned' : 'done']);

        return $event;
    }

    public function delete(CalendarEvent $event): void
    {
        $event->delete();
    }
}
