<?php

namespace App\Repositories\Contracts;

use App\Models\CrmCampaign;
use Illuminate\Support\Collection;

/** CRM campaigns. Extra listing filters: campaign_status, channel. */
interface CrmCampaignRepository extends CrmListing
{
    /** Members with their lead or contact, by name order of addition. */
    public function members(CrmCampaign $campaign): Collection;

    /**
     * Results: members, contacted, responded, leads from the campaign, how many were converted, deals won from them and
     * the won amount. One query per figure group, never per member.
     *
     * @return array{members: int, contacted: int, responded: int, leads: int, converted: int, deals_won: int, won_amount: float}
     */
    public function results(CrmCampaign $campaign): array;

    /** Adds leads and contacts not yet in the campaign; returns how many were added. @param int[] $leadIds @param int[] $contactIds */
    public function addMembers(CrmCampaign $campaign, array $leadIds, array $contactIds): int;
}
