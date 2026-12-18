<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Requests\Crm\CampaignMembersRequest;
use App\Http\Requests\Crm\CampaignRequest;
use App\Models\CrmCampaign;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/** /api/crm/campaigns (see RecordController for the shared rules and list parameters). */
class CampaignController extends RecordController
{
    public function __construct(CrmRecordSaver $saver, private readonly CrmCampaignRepository $campaigns)
    {
        parent::__construct($saver);
    }

    protected function repository(): CrmListing
    {
        return $this->campaigns;
    }

    protected function singular(): string
    {
        return 'campaign';
    }

    protected function filterKeys(): array
    {
        return ['campaign_status', 'channel'];
    }

    protected function detailRelations(): array
    {
        return ['owner'];
    }

    public function store(CampaignRequest $request): JsonResponse
    {
        return $this->storeRecord($request);
    }

    public function show(CrmCampaign $campaign): JsonResponse
    {
        return $this->showRecord($campaign);
    }

    public function update(CampaignRequest $request, CrmCampaign $campaign): JsonResponse
    {
        return $this->updateRecord($request, $campaign);
    }

    public function toggleActive(CrmCampaign $campaign): JsonResponse
    {
        return $this->toggleRecord($campaign);
    }

    /** GET /api/crm/campaigns/{campaign}/members */
    public function members(CrmCampaign $campaign): JsonResponse
    {
        Gate::authorize('view', $campaign);

        return $this->success($this->campaigns->members($campaign)->map(fn ($m) => [
            'id' => $m->crm_campaign_member_id,
            'type' => $m->crm_lead_id ? 'lead' : 'contact',
            'record_id' => $m->crm_lead_id ?? $m->crm_contact_id,
            'name' => $m->name(),
            'status' => $m->status,
            'responded_at' => $m->responded_at?->toIso8601String(),
        ])->values(), 'Members retrieved.');
    }

    /** POST /api/crm/campaigns/{campaign}/members {lead_ids: [], contact_ids: []}: people already in it are skipped. */
    public function addMembers(CampaignMembersRequest $request, CrmCampaign $campaign): JsonResponse
    {
        $added = $this->campaigns->addMembers($campaign, $request->leadIds(), $request->contactIds());

        return $this->success(['added' => $added], $added === 1 ? '1 member added.' : "{$added} members added.");
    }

    /** GET /api/crm/campaigns/{campaign}/results */
    public function results(CrmCampaign $campaign): JsonResponse
    {
        Gate::authorize('view', $campaign);

        return $this->success($this->campaigns->results($campaign), 'Results retrieved.');
    }
}
