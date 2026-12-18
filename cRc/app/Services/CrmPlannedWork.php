<?php

namespace App\Services;

use App\Http\Requests\Crm\FinishActivityRequest;
use App\Http\Requests\Crm\PlannedActivityRequest;
use App\Models\CrmActivity;
use App\Repositories\Contracts\CrmActivityRepository;

/**
 * Planning and changing a task, meeting or call, for the web pages and the API alike: saves it and tells the person it
 * was given to (never the one who did it).
 */
class CrmPlannedWork
{
    public function __construct(
        private readonly CrmActivityRepository $activities,
        private readonly CrmNotifier $notifier,
    ) {}

    public function plan(PlannedActivityRequest $request): CrmActivity
    {
        $activity = $this->activities->createPlanned($request->activityData());
        $this->notifier->assigned($activity->kind, $activity, $activity->user_id, $request->user());

        return $activity;
    }

    /** Finish once (done or cancelled). An agent completing it tells the admins. */
    public function finish(FinishActivityRequest $request, CrmActivity $activity): CrmActivity
    {
        $this->activities->finish($activity, $request->input('status'), $request->input('outcome'), $request->input('notes'));

        if ($activity->status === 'done') {
            $this->notifier->teamActivity('work_done', $activity->kind, $activity, $request->user());
        }

        return $activity;
    }

    public function change(PlannedActivityRequest $request, CrmActivity $activity): CrmActivity
    {
        $previous = $activity->user_id;
        $this->activities->updatePlanned($activity, $request->activityData());

        if ($activity->user_id !== $previous) {
            $this->notifier->assigned($activity->kind, $activity, $activity->user_id, $request->user());
        }

        return $activity;
    }
}
