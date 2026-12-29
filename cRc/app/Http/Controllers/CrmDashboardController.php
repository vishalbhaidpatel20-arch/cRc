<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmDealRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Support\DeskPage;
use App\Support\UserTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Response;

class CrmDashboardController extends Controller
{
    public function __invoke(Request $request, CrmLeadRepository $leads, CrmDealRepository $deals,
        CrmActivityRepository $activities, CrmCampaignRepository $campaigns): Response
    {
        $zone = UserTime::zone($request);
        $day = CarbonImmutable::now($zone)->startOfDay();

        return DeskPage::render('crm.dashboard', [
            'pipeline' => $deals->pipeline(),
            'sources' => $leads->sourceCounts(),
            'leads' => $leads->listing(null, null, null, null, 'active', 5)->items(),
            'deals' => $deals->listing(['stage' => 'open', 'sort' => 'amount', 'direction' => 'desc'], 3)->items(),
            'agenda' => $activities->plannedBetween($request->user()->getKey(), $day->utc(), $day->endOfDay()->utc())->where('status', 'open'),
            'campaigns' => $campaigns->listing(['sort' => 'created_at', 'direction' => 'desc'], 3)->items(),
            'zone' => $zone,
        ]);
    }
}
