<?php

namespace App\Repositories;

use App\Models\CrmCampaign;
use App\Models\CrmCampaignMember;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Repositories\Contracts\CrmCampaignRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentCrmCampaignRepository extends EloquentCrmRepository implements CrmCampaignRepository
{
    protected array $sortable = ['starts_on', 'name', 'budget', 'created_at'];

    protected string $defaultDirection = 'desc';

    protected function model(): string
    {
        return CrmCampaign::class;
    }

    public function __construct()
    {
        $this->withCount = ['members', 'members as responded_count' => fn ($q) => $q->where('status', 'responded'), 'leads'];
    }

    protected function filter(Builder $query, array $filters): void
    {
        $query->when(in_array($filters['campaign_status'] ?? null, CrmCampaign::STATUSES, true), fn ($q) => $q->where('crm_campaigns.status', $filters['campaign_status']))
            ->when(in_array($filters['channel'] ?? null, CrmCampaign::CHANNELS, true), fn ($q) => $q->where('crm_campaigns.channel', $filters['channel']));
    }

    public function members(CrmCampaign $campaign): Collection
    {
        return $campaign->members()->with(['lead:crm_lead_id,name,email,phone', 'contact:crm_contact_id,name,email,phone'])
            ->orderBy('crm_campaign_member_id')->get();
    }

    public function results(CrmCampaign $campaign): array
    {
        $m = CrmCampaignMember::where('crm_campaign_id', $campaign->crm_campaign_id)
            ->selectRaw("COUNT(*) AS members, SUM(status IN ('contacted','responded')) AS contacted, SUM(status = 'responded') AS responded")
            ->toBase()->first();

        // Through the scoped models: an admin gets the whole campaign, an agent the leads and deals they own.
        $leads = CrmLead::where('crm_campaign_id', $campaign->crm_campaign_id)
            ->selectRaw('COUNT(*) AS leads, SUM(converted_at IS NOT NULL) AS converted')->toBase()->first();
        $won = CrmDeal::where('stage', 'won')
            ->whereIn('crm_lead_id', fn ($q) => $q->select('crm_lead_id')->from('crm_leads')->where('crm_campaign_id', $campaign->crm_campaign_id))
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(amount), 0) AS amount')->toBase()->first();

        return [
            'members' => (int) $m->members, 'contacted' => (int) ($m->contacted ?? 0), 'responded' => (int) ($m->responded ?? 0),
            'leads' => (int) $leads->leads, 'converted' => (int) ($leads->converted ?? 0),
            'deals_won' => (int) $won->n, 'won_amount' => (float) $won->amount,
        ];
    }

    public function addMembers(CrmCampaign $campaign, array $leadIds, array $contactIds): int
    {
        $rows = array_merge(
            array_map(fn ($id) => ['crm_campaign_id' => $campaign->crm_campaign_id, 'crm_lead_id' => (int) $id, 'crm_contact_id' => null, 'status' => 'added'], array_unique($leadIds)),
            array_map(fn ($id) => ['crm_campaign_id' => $campaign->crm_campaign_id, 'crm_lead_id' => null, 'crm_contact_id' => (int) $id, 'status' => 'added'], array_unique($contactIds)),
        );

        // One statement; the unique keys skip anyone already in the campaign.
        return $rows === [] ? 0 : CrmCampaignMember::insertOrIgnore($rows);
    }
}
