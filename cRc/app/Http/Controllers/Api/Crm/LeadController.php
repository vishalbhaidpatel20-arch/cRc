<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\AssignLeadRequest;
use App\Http\Requests\Crm\ConvertLeadRequest;
use App\Http\Requests\Crm\LeadRequest;
use App\Http\Resources\Crm\LeadResource;
use App\Models\CrmLead;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Services\CrmLeadConversion;
use App\Services\CrmNotifier;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * CRM leads over the API (bearer token). The same rules as the web pages: the `crm_owner_visibility` scope and
 * CrmLeadPolicy (an agent only reaches their own leads, anything else is a 404), LeadRequest (forward-only status,
 * owner decided server-side, closing needs an activity). Leads are never deleted: deactivate with PATCH is_active.
 */
class LeadController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly CrmLeadRepository $leads, private readonly CrmNotifier $notifier) {}

    /**
     * GET /api/crm/leads?search=&status=&source_id=&owner_id=&active=active|inactive|all&sort=created_at|name|score|status&direction=asc|desc&per_page=
     */
    public function index(Request $request): JsonResponse
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $int = fn (string $key) => ctype_digit($text($key)) ? (int) $text($key) : null;

        $leads = $this->leads->listing(
            $text('search'),
            $text('status') ?: null,
            $int('source_id'),
            $request->user()->isAdmin() ? $int('owner_id') : null,
            in_array($text('active'), ['active', 'inactive', 'all'], true) ? $text('active') : 'active',
            min(max($int('per_page') ?? 20, 1), 100),
            $text('sort') ?: null,
            $text('direction') === 'asc' ? 'asc' : 'desc',
        )->withQueryString();

        return $this->success(LeadResource::collection($leads)->response()->getData(true), 'Leads retrieved.');
    }

    public function store(LeadRequest $request): JsonResponse
    {
        $lead = $this->leads->create($request->leadData() + ['is_active' => true]);
        $this->notifier->assigned('lead', $lead, $lead->owner_id, $request->user());
        $this->notifier->teamActivity('lead_added', 'lead', $lead, $request->user());

        return $this->created(new LeadResource($lead->refresh()->load(['source', 'owner'])), 'Lead created.');
    }

    public function show(CrmLead $lead): JsonResponse
    {
        Gate::authorize('view', $lead);

        return $this->success(new LeadResource($lead->load(['source', 'owner', 'activities.user'])), 'Lead retrieved.');
    }

    /** PATCH: send only the fields that change. */
    public function update(LeadRequest $request, CrmLead $lead): JsonResponse
    {
        $this->leads->update($lead, $request->leadData());

        return $this->success(new LeadResource($lead->refresh()->load(['source', 'owner'])), 'Lead updated.');
    }

    /** POST /api/crm/leads/{lead}/active: deactivate or activate (never deleted). */
    public function toggleActive(CrmLead $lead): JsonResponse
    {
        Gate::authorize('toggle', $lead);
        $active = $lead->toggleActive();

        return $this->success(new LeadResource($lead->load(['source', 'owner'])), $active ? 'Lead activated.' : 'Lead deactivated.');
    }

    /** Admins only (CrmLeadPolicy::reassign). */
    public function assign(AssignLeadRequest $request, CrmLead $lead): JsonResponse
    {
        $this->leads->update($lead, ['owner_id' => (int) $request->validated('owner_id')]);

        return $this->success(new LeadResource($lead->refresh()->load(['source', 'owner'])), 'Lead assigned.');
    }

    /** POST /api/crm/leads/{lead}/convert: a qualified lead becomes a contact at a new or existing account, plus an optional deal. */
    public function convert(ConvertLeadRequest $request, CrmLead $lead, CrmLeadConversion $conversion): JsonResponse
    {
        $made = $conversion->convert($lead, $request->validated(), $request->user());

        return $this->success([
            'lead' => new LeadResource($lead->refresh()->load(['source', 'owner'])),
            'account' => ['id' => $made['account']->crm_account_id, 'name' => $made['account']->name],
            'contact' => ['id' => $made['contact']->crm_contact_id, 'name' => $made['contact']->name],
            'deal' => $made['deal'] ? ['id' => $made['deal']->crm_deal_id, 'name' => $made['deal']->name] : null,
        ], 'Lead converted.');
    }

    /** GET /api/crm/sources: the active lead sources, for a client's picker. */
    public function sources(): JsonResponse
    {
        return $this->success(
            $this->leads->sources()->map(fn ($s) => ['id' => $s->crm_source_id, 'name' => $s->name])->values(),
            'Sources retrieved.',
        );
    }
}
