<?php

namespace App\Http\Controllers\Crm;

use App\Http\Requests\Crm\CampaignMembersRequest;
use App\Http\Requests\Crm\CampaignMemberStatusRequest;
use App\Http\Requests\Crm\CampaignRequest;
use App\Models\CrmCampaign;
use App\Models\CrmCampaignMember;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\CrmListing;
use App\Services\CrmRecordSaver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** CRM campaigns (tracking only: nothing is sent from here). Members are leads or contacts; results come from the data. */
class CrmCampaignController extends CrmRecordController
{
    public function __construct(
        CrmLeadRepository $leads,
        CrmRecordSaver $saver,
        private readonly CrmCampaignRepository $campaigns,
        private readonly CrmContactRepository $contacts,
    ) {
        parent::__construct($leads, $saver);
    }

    protected function repository(): CrmListing
    {
        return $this->campaigns;
    }

    protected function modelClass(): string
    {
        return CrmCampaign::class;
    }

    protected function slug(): string
    {
        return 'campaigns';
    }

    protected function singular(): string
    {
        return 'campaign';
    }

    protected function blank(Request $request): array
    {
        return parent::blank($request) + ['channel' => 'email', 'status' => 'planned', 'budget' => 0];
    }

    protected function filterKeys(): array
    {
        return ['campaign_status', 'channel'];
    }

    /** @param  CrmCampaign  $record */
    protected function showData(Model $record): array
    {
        $members = $this->campaigns->members($record);

        return [
            'members' => $members,
            'results' => $this->campaigns->results($record),
            // Pickers leave out who is already in the campaign.
            'pickLeads' => $this->leads->pickList()->whereNotIn('crm_lead_id', $members->pluck('crm_lead_id')->filter())->values(),
            'pickContacts' => $this->contacts->pickList()->whereNotIn('crm_contact_id', $members->pluck('crm_contact_id')->filter())->values(),
        ];
    }

    public function addMembers(CampaignMembersRequest $request, CrmCampaign $campaign): RedirectResponse
    {
        $added = $this->campaigns->addMembers($campaign, $request->leadIds(), $request->contactIds());

        return redirect()->route('crm.campaigns.show', $campaign)->with('status', $added === 1 ? '1 member added.' : "{$added} members added.");
    }

    public function memberStatus(CampaignMemberStatusRequest $request, CrmCampaign $campaign, CrmCampaignMember $member): RedirectResponse
    {
        abort_unless($member->crm_campaign_id === $campaign->crm_campaign_id, 404);

        $status = $request->input('status');
        $member->update(['status' => $status, 'responded_at' => $status === 'responded' ? ($member->responded_at ?? now()->utc()) : null]);

        return back()->with('status', $member->name().' marked '.CrmCampaign::label($status).'.');
    }

    public function show(CrmCampaign $campaign): Response
    {
        return $this->showRecord($campaign);
    }

    public function store(CampaignRequest $request): RedirectResponse
    {
        return $this->storeRecord($request);
    }

    public function edit(CrmCampaign $campaign): Response
    {
        return $this->editRecord($campaign);
    }

    public function update(CampaignRequest $request, CrmCampaign $campaign): RedirectResponse
    {
        return $this->updateRecord($request, $campaign);
    }

    public function toggleActive(CrmCampaign $campaign): RedirectResponse
    {
        return $this->toggleRecord($campaign);
    }
}
