<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\ActivityRequest;
use App\Http\Resources\Crm\ActivityResource;
use App\Models\CrmLead;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** A lead's activities over the API. Append-only: list and add, no edit or delete. */
class LeadActivityController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly CrmActivityRepository $activities) {}

    public function index(CrmLead $lead): JsonResponse
    {
        Gate::authorize('view', $lead);

        return $this->success(ActivityResource::collection($this->activities->forLead($lead)), 'Activities retrieved.');
    }

    public function store(ActivityRequest $request, CrmLead $lead): JsonResponse
    {
        $activity = $this->activities->log($lead, $request->user(), $request->activityData());

        return $this->created(new ActivityResource($activity->refresh()->load('user')), 'Activity logged.');
    }
}
