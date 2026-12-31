<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\FinishActivityRequest;
use App\Http\Requests\Crm\PlannedActivityRequest;
use App\Models\CrmActivity;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Services\CrmPlannedWork;
use App\Support\CrmPickers;
use App\Support\DeskPage;
use App\Support\UserTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * Tasks, Meetings and Calls: planned CRM work, one controller for all three (the route gives the kind as a default).
 * An agent sees their own and the ones on records they own (the activity scope); open items can be changed, then marked
 * done or cancelled once. Nothing is ever deleted.
 */
class CrmActivityController extends Controller
{
    public function __construct(
        private readonly CrmActivityRepository $activities,
        private readonly CrmLeadRepository $leads,
        private readonly CrmPickers $pickers,
        private readonly CrmPlannedWork $work,
    ) {}

    public function index(Request $request, string $kind): Response
    {
        $user = $request->user();
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $filters = [
            'q' => $text('q'),
            'status' => in_array($text('status'), [...CrmActivity::STATUSES, 'all'], true) ? $text('status') : 'open',
            'due' => in_array($text('due'), ['overdue', 'today', 'week'], true) ? $text('due') : '',
            'owner_id' => $user->isAdmin() ? $text('owner_id') : '',
        ];

        return DeskPage::render('crm.activities.index', [
            'kind' => $kind,
            'slug' => array_search($kind, CrmActivity::PLANNED_KINDS, true),
            'items' => $this->activities->planned($kind, $filters, UserTime::zone($request), config('crc.per_page'))->withQueryString(),
            'filters' => $filters,
            'tz' => UserTime::zone($request),
            'owners' => $user->isAdmin() ? $this->leads->owners() : collect(),
            'counts' => $this->activities->plannedCounts($kind),
        ] + $this->pickers->forPlanForm($user));
    }

    /** One task, meeting or call: its details, what it is about, and Edit / Finish while open. */
    public function show(Request $request, CrmActivity $activity): Response
    {
        $activity->loadMissing(['user', 'lead', 'account', 'contact', 'deal']);   // before the policy, which reads the owners
        Gate::authorize('view', $activity);
        abort_unless(in_array($activity->kind, CrmActivity::PLANNED_KINDS, true) && $activity->due_at, 404);   // log entries live on their lead

        return DeskPage::render('crm.activities.show', [
            'item' => $activity,
            'kind' => $activity->kind,
            'slug' => array_search($activity->kind, CrmActivity::PLANNED_KINDS, true),
            'tz' => UserTime::zone($request),
            'counts' => $this->activities->plannedCounts($activity->kind),
            'adjacentActivities' => $this->activities->adjacentPlanned($activity),
        ] + $this->pickers->forPlanForm($request->user()));
    }

    public function store(PlannedActivityRequest $request): RedirectResponse
    {
        $activity = $this->work->plan($request);

        return $this->back($request, $activity, ucfirst($activity->kind).' planned.');
    }

    public function update(PlannedActivityRequest $request, CrmActivity $activity): RedirectResponse
    {
        $this->work->change($request, $activity);

        return $this->back($request, $activity, ucfirst($activity->kind).' updated.');
    }

    public function finish(FinishActivityRequest $request, CrmActivity $activity): RedirectResponse
    {
        $this->work->finish($request, $activity);

        return $this->back($request, $activity, ucfirst($activity->kind).($activity->status === 'done' ? ' marked done.' : ' cancelled.'));
    }

    /** Back to where the form was (the calendar, a record page or the list). */
    private function back(Request $request, CrmActivity $activity, string $message): RedirectResponse
    {
        $slug = array_search($activity->kind, CrmActivity::PLANNED_KINDS, true) ?: 'tasks';
        $to = $request->input('return_to');
        $safe = is_string($to) && str_starts_with($to, url('/crm'));

        return ($safe ? redirect()->to($to) : redirect()->route('crm.'.$slug.'.index'))->with('status', $message);
    }
}
