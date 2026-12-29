<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\CrmActivity;
use App\Repositories\Contracts\CalendarEventRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Support\CrmPickers;
use App\Support\DeskPage;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The CRM's own calendar (separate from the support desk's): the signed-in user's planned CRM tasks, meetings and calls
 * by due day, in their own clock, with a form to plan new ones. Admins may look at another person's (?user_id=).
 */
class CrmCalendarController extends Controller
{
    public function __construct(
        private readonly CrmActivityRepository $activities,
        private readonly CalendarEventRepository $plans,
        private readonly CrmPickers $pickers,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tz = UserTime::zone($request);
        $today = CarbonImmutable::now($tz)->startOfDay();

        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))
            ? CarbonImmutable::createFromFormat('Y-m-d', $request->query('month').'-01', $tz)->startOfDay()
            : null;
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day')) && strtotime((string) $request->query('day'))
            ? CarbonImmutable::createFromFormat('Y-m-d', $request->query('day'), $tz)->startOfDay()
            : null;
        $month ??= ($day ?? $today)->startOfMonth();

        $gridStart = $month->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $selected = $day && $day->between($gridStart, $gridEnd) ? $day : ($today->isSameMonth($month) ? $today : $month);

        $whose = $user->isAdmin() && $request->integer('user_id') ? $request->integer('user_id') : $user->user_id;

        $items = $this->activities->plannedBetween($whose, $gridStart->utc()->format('Y-m-d H:i:s'), $gridEnd->endOfDay()->utc()->format('Y-m-d H:i:s'))
            ->groupBy(fn ($a) => UserTime::local($a->due_at, $tz)->format('Y-m-d'));

        // Your own plans tagged CRM (pink) sit beside the CRM's tasks, meetings and calls. Plans are private: never another user's.
        $plans = $whose === $user->user_id
            ? $this->plans->forUserBetween($user->user_id, $gridStart->utc()->format('Y-m-d H:i:s'), $gridEnd->endOfDay()->utc()->format('Y-m-d H:i:s'), 'crm')
                ->groupBy(fn ($e) => UserTime::local($e->start_at, $tz)->format('Y-m-d'))
            : collect();

        return DeskPage::render('crm.calendar.index', [
            'plans' => $plans,
            'tz' => $tz, 'today' => $today, 'month' => $month, 'selected' => $selected,
            'gridStart' => $gridStart, 'gridEnd' => $gridEnd, 'items' => $items, 'whose' => $whose,
            'kinds' => CrmActivity::PLANNED_KINDS, 'reminders' => CrmActivity::REMINDERS,
        ] + $this->pickers->forPlanForm($user));
    }
}
