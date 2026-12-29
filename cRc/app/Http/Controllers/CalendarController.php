<?php

namespace App\Http\Controllers;

use App\Http\Requests\Calendar\CalendarEventRequest;
use App\Models\CalendarEvent;
use App\Repositories\Contracts\CalendarEventRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Support\DeskPage;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The calendar: tickets by due date (overdue in red) and their own plans, for admins and agents alike.
 * Plans are personal: every query and every change goes through the signed-in user, nobody can see or touch someone else's.
 * Tickets follow the usual rule (the Ticket scope: agents see only theirs, admins all).
 */
class CalendarController extends Controller
{
    public function __construct(
        private readonly CalendarEventRepository $plans,
        private readonly TicketRepository $tickets,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tz = UserTime::zone($request);
        $today = CarbonImmutable::now($tz)->startOfDay();

        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))
            ? CarbonImmutable::createFromFormat('Y-m-d', $request->query('month').'-01', $tz)->startOfDay()
            : $today->startOfMonth();

        $gridStart = $month->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        // The selected day: ?day= when it is a real date inside the grid, else today (when in this month) or the 1st.
        $selected = null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day'))) {
            try {
                $candidate = CarbonImmutable::createFromFormat('Y-m-d', $request->query('day'), $tz)->startOfDay();
                $selected = $candidate->between($gridStart, $gridEnd) ? $candidate : null;
            } catch (\Throwable) {
                $selected = null;
            }
        }
        $selected ??= $today->isSameMonth($month) ? $today : $month->startOfMonth();

        // Tickets are plain dates; plans are UTC instants shown in the viewer's clock.
        $from = $gridStart->format('Y-m-d').' 00:00:00';
        $to = $gridEnd->format('Y-m-d').' 23:59:59';

        $tickets = $this->tickets->openDueBetween($from, $to)
            ->groupBy(fn ($t) => $t->due_at->format('Y-m-d'));

        $events = $this->plans->forUserBetween($user->user_id, $gridStart->utc()->format('Y-m-d H:i:s'), $gridEnd->utc()->format('Y-m-d H:i:s'))
            ->groupBy(fn ($e) => UserTime::local($e->start_at, $tz)->format('Y-m-d'));

        return DeskPage::render('calendar.index', [
            'tz' => $tz,
            'today' => $today,
            'month' => $month,
            'selected' => $selected,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'tickets' => $tickets,
            'events' => $events,
            'overdue' => $this->tickets->overdue(8),
            'overdueTotal' => $this->tickets->overdueCount(),
            'dueTodayCount' => $this->tickets->dueLaterTodayCount($today->format('Y-m-d')),
            'plansToday' => ($events[$today->format('Y-m-d')] ?? collect())->where('status', 'planned')->count(),
            'reminders' => CalendarEvent::REMINDERS,
        ]);
    }

    public function store(CalendarEventRequest $request): RedirectResponse
    {
        [$data, $local] = $request->plan();

        $this->plans->create($data + ['user_id' => $request->user()->user_id, 'status' => 'planned']);

        return $this->backToDay($local)->with('status', 'Added to your calendar.');
    }

    /** Someone else's plan is already a 404 in CalendarEventRequest, before anything is validated. */
    public function update(CalendarEventRequest $request, CalendarEvent $event): RedirectResponse
    {
        [$data, $local] = $request->plan();

        // Moving the plan or changing its reminder re-arms the reminder; fixing a typo in the title must not send it again.
        $rescheduled = ! $event->start_at->equalTo($data['start_at']) || $event->remind_minutes !== $data['remind_minutes'];
        if (! $rescheduled) {
            unset($data['reminded_at']);
        }

        $this->plans->update($event, $data);

        return $this->backToDay($local)->with('status', 'Plan updated.');
    }

    /** Tick a plan off (or put it back). A plan that is done never sends its reminder. */
    public function toggleDone(Request $request, CalendarEvent $event): RedirectResponse
    {
        $this->own($request, $event);

        $this->plans->toggleDone($event);

        return back()->with('status', $event->isDone() ? 'Marked done.' : 'Back on your plan.');
    }

    public function destroy(Request $request, CalendarEvent $event): RedirectResponse
    {
        $this->own($request, $event);
        $local = UserTime::local($event->start_at, UserTime::zone($request));

        $this->plans->delete($event);

        return $this->backToDay($local)->with('status', 'Removed from your calendar.');
    }

    // ---- helpers ----------------------------------------------------------

    /** A user can only reach their own plans; anyone else's looks like it does not exist. */
    private function own(Request $request, CalendarEvent $event): void
    {
        abort_unless($event->user_id === $request->user()->user_id, 404);
    }

    private function backToDay(CarbonImmutable $local): RedirectResponse
    {
        return redirect()->route('calendar.index', ['month' => $local->format('Y-m'), 'day' => $local->format('Y-m-d')]);
    }
}
