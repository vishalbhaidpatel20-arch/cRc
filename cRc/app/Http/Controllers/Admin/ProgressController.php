<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AgentProgress;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin only (the route is behind role:admin): the daily check of what each agent did and whether it is completed. */
class ProgressController extends Controller
{
    public function __invoke(Request $request, AgentProgress $progress): View
    {
        $zone = UserTime::zone($request);
        $today = CarbonImmutable::now($zone)->startOfDay();

        // ?date=YYYY-MM-DD in the admin's own clock; anything invalid or in the future falls back to today.
        $day = $today;
        $asked = $request->query('date');
        if (is_string($asked) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked)) {
            try {
                $picked = CarbonImmutable::createFromFormat('!Y-m-d', $asked, $zone);
                $day = $picked->greaterThan($today) ? $today : $picked;
            } catch (\Throwable) {
                $day = $today;
            }
        }

        $rows = $progress->forDay($day, $zone);

        return view('admin.progress', [
            'day' => $day,
            'isToday' => $day->isSameDay($today),
            'previous' => $day->subDay()->format('Y-m-d'),
            'next' => $day->isSameDay($today) ? null : $day->addDay()->format('Y-m-d'),
            'rows' => $rows,
            'totals' => [
                'resolved' => $rows->sum('resolved'),
                'conversations' => $rows->sum('conversations'),
                'followups_done' => $rows->sum('followups_done'),
                'attention' => $rows->where('verdict', AgentProgress::ATTENTION)->count(),
                'idle' => $rows->where('verdict', AgentProgress::IDLE)->count(),
                'planned' => $rows->sum('planned'),
                'plan_done' => $rows->sum('plan_done'),
            ],
        ]);
    }
}
