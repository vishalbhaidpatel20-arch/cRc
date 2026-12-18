<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\FinishActivityRequest;
use App\Http\Requests\Crm\PlannedActivityRequest;
use App\Http\Resources\Crm\ActivityResource;
use App\Models\CrmActivity;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Services\CrmPlannedWork;
use App\Support\ApiResponse;
use App\Support\UserTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Tasks, meetings and calls over the API (the web rules: the activity scope, CrmActivityPolicy, PlannedActivityRequest).
 * Open items can be changed, then finished once (done or cancelled). Nothing is deleted. Times are UTC in replies; input
 * is read in the caller's time zone (a `tz` field such as Asia/Kolkata, else the app's).
 */
class PlannedActivityController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CrmActivityRepository $activities,
        private readonly CrmPlannedWork $work,
    ) {}

    /** GET /api/crm/activities?kind=task|meeting|call&status=open|done|cancelled|all&due=overdue|today|week&search=&owner_id=&per_page= */
    public function index(Request $request): JsonResponse
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $kind = in_array($text('kind'), CrmActivity::PLANNED_KINDS, true) ? $text('kind') : 'task';
        $perPage = ctype_digit($text('per_page')) ? min(max((int) $text('per_page'), 1), 100) : 20;

        $page = $this->activities->planned($kind, [
            'q' => $text('search'),
            'status' => in_array($text('status'), [...CrmActivity::STATUSES, 'all'], true) ? $text('status') : 'open',
            'due' => $text('due'),
            'owner_id' => $request->user()->isAdmin() ? $text('owner_id') : '',
        ], UserTime::zone($request), $perPage)->withQueryString();

        return $this->success(ActivityResource::collection($page)->response()->getData(true), ucfirst($kind).'s retrieved.');
    }

    public function show(CrmActivity $activity): JsonResponse
    {
        Gate::authorize('view', $activity);

        return $this->success(new ActivityResource($activity->load('user')), 'Activity retrieved.');
    }

    /** POST /api/crm/activities {kind, title, due_at, ...} */
    public function store(PlannedActivityRequest $request): JsonResponse
    {
        $activity = $this->work->plan($request);

        return $this->created(new ActivityResource($activity->refresh()->load('user')), ucfirst($activity->kind).' planned.');
    }

    /** PATCH: only while open; send only the fields that change. */
    public function update(PlannedActivityRequest $request, CrmActivity $activity): JsonResponse
    {
        $this->work->change($request, $activity);

        return $this->success(new ActivityResource($activity->refresh()->load('user')), ucfirst($activity->kind).' updated.');
    }

    /** POST /api/crm/activities/{activity}/finish {status: done|cancelled, outcome, notes} */
    public function finish(FinishActivityRequest $request, CrmActivity $activity): JsonResponse
    {
        $this->activities->finish($activity, $request->input('status'), $request->input('outcome'), $request->input('notes'));

        return $this->success(new ActivityResource($activity->load('user')), ucfirst($activity->kind).' '.($activity->status === 'done' ? 'done.' : 'cancelled.'));
    }
}
