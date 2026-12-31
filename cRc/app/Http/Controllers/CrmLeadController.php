<?php

namespace App\Http\Controllers;

use App\Http\Requests\Crm\ActivityRequest;
use App\Http\Requests\Crm\AssignLeadRequest;
use App\Http\Requests\Crm\ConvertLeadRequest;
use App\Http\Requests\Crm\LeadRequest;
use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Services\CrmLeadConversion;
use App\Services\CrmNotifier;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * CRM Desk leads. Everyone signed in may use them; an agent only reaches the leads they own (`crm_owner_visibility`
 * scope + CrmLeadPolicy, anything else is a 404). Leads are deactivated, never deleted. Only admins pick or change the owner.
 */
class CrmLeadController extends Controller
{
    public function __construct(
        private readonly CrmLeadRepository $leads,
        private readonly CrmActivityRepository $activities,
        private readonly CrmCampaignRepository $campaigns,
        private readonly CrmAccountRepository $accounts,
        private readonly CrmNotifier $notifier,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $active = in_array($text('status'), ['active', 'inactive', 'all'], true) ? $text('status') : 'active';
        $leadStatus = in_array($text('lead_status'), [...CrmLead::STATUSES, 'converted'], true) ? $text('lead_status') : '';

        $leads = $this->leads->listing(
            $text('q'),
            $leadStatus ?: null,
            $request->filled('source_id') ? (int) $request->query('source_id') : null,
            $user->isAdmin() && $request->filled('owner_id') ? (int) $request->query('owner_id') : null,
            $active,
            config('crc.per_page'),
        )->withQueryString();

        $newLead = new CrmLead(['is_active' => true, 'status' => 'new', 'score' => 0, 'owner_id' => $user->user_id]);

        return DeskPage::render('crm.leads.index', [
            'leads' => $leads,
            'active' => $active,
            'leadStatus' => $leadStatus,
            'counts' => $this->leads->statusCounts(),
            'newLead' => $newLead,
            'filterSources' => $this->leads->sources(),
            'owners' => $user->isAdmin() ? $this->leads->owners() : collect(),
        ] + $this->formData($newLead));
    }

    /** The lead's details, its activity log (append-only) and the "Log activity" and "Edit lead" pop-ups. */
    public function show(CrmLead $lead): Response
    {
        Gate::authorize('view', $lead);
        $lead->load(['source', 'owner', 'campaign', 'convertedAccount', 'convertedContact', 'convertedDeal']);

        return DeskPage::render('crm.leads.show', [
            'lead' => $lead,
            'adjacentLeads' => $this->leads->adjacentActive($lead->crm_lead_id),
            'activities' => $this->activities->forLead($lead),
            'kinds' => CrmActivity::KINDS,
            'convertAccounts' => Gate::allows('convert', $lead) ? $this->accounts->pickList() : collect(),
            'counts' => $this->leads->statusCounts(),
        ] + $this->formData($lead));
    }

    /** Qualified lead => contact at a new or existing account, plus an optional deal (App\Services\CrmLeadConversion). */
    public function convert(ConvertLeadRequest $request, CrmLead $lead, CrmLeadConversion $conversion): RedirectResponse
    {
        $made = $conversion->convert($lead, $request->validated(), $request->user());

        return redirect()->route('crm.leads.show', $lead)
            ->with('status', "Lead converted: contact {$made['contact']->name} at {$made['account']->name}".($made['deal'] ? ", deal {$made['deal']->name}." : '.'));
    }

    public function storeActivity(ActivityRequest $request, CrmLead $lead): RedirectResponse
    {
        $this->activities->log($lead, $request->user(), $request->activityData());

        return redirect()->route('crm.leads.show', $lead)->with('status', 'Activity logged.');
    }

    /** Leads per owner by status, plus activities. Admins see everyone; the lead scope gives an agent only their own row. */
    public function report(): Response
    {
        return DeskPage::render('crm.leads.report', ['rows' => $this->leads->ownerReport()]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', CrmLead::class);
        $lead = new CrmLead(['is_active' => true, 'status' => 'new', 'score' => 0, 'owner_id' => $request->user()->user_id]);

        return DeskPage::render('crm.leads.form', ['lead' => $lead] + $this->formData($lead));
    }

    public function store(LeadRequest $request): RedirectResponse
    {
        $lead = $this->leads->create($request->leadData() + ['is_active' => true]);
        $this->notifier->assigned('lead', $lead, $lead->owner_id, $request->user());
        $this->notifier->teamActivity('lead_added', 'lead', $lead, $request->user());

        // Newest first, so the new lead is on the first page.
        return redirect()->route('crm.leads.index')
            ->with('status', "Lead {$lead->name} created.")
            ->with('highlight', $lead->crm_lead_id);
    }

    public function edit(CrmLead $lead): Response
    {
        Gate::authorize('update', $lead);

        return DeskPage::render('crm.leads.form', ['lead' => $lead] + $this->formData($lead));
    }

    public function update(LeadRequest $request, CrmLead $lead): RedirectResponse
    {
        $previousOwner = $lead->owner_id;
        $this->leads->update($lead, $request->leadData());
        if ($lead->owner_id !== $previousOwner) {
            $this->notifier->assigned('lead', $lead, $lead->owner_id, $request->user());
        }

        return redirect()->route('crm.leads.index')
            ->with('status', 'Lead updated.')
            ->with('highlight', $lead->crm_lead_id);
    }

    public function toggleActive(CrmLead $lead): RedirectResponse
    {
        Gate::authorize('toggle', $lead);

        return back()->with('status', $lead->toggleActive() ? 'Lead activated.' : 'Lead deactivated.');
    }

    public function assign(AssignLeadRequest $request, CrmLead $lead): RedirectResponse
    {
        $owner = $request->validated('owner_id');
        $this->leads->update($lead, ['owner_id' => (int) $owner]);
        $lead->refresh()->load('owner');
        $this->notifier->assigned('lead', $lead, (int) $owner, $request->user());

        return back()->with('status', 'Lead assigned to '.$lead->owner?->full_name.'.');
    }

    /** Lists the form needs: active sources (plus the lead's own) and, for admins, the owner picker. */
    private function formData(CrmLead $lead): array
    {
        return [
            'sources' => $this->leads->sources($lead->crm_source_id),
            'campaigns' => $this->campaigns->pickList($lead->crm_campaign_id),
            'formOwners' => auth()->user()->isAdmin() ? $this->leads->owners() : collect(),
        ];
    }
}
