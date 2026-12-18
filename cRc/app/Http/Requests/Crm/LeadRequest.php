<?php

namespace App\Http\Requests\Crm;

use App\Models\CrmCampaign;
use App\Models\CrmLead;
use App\Rules\ActiveUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creating and editing a CRM lead. authorize() runs before the rules (policy, `crm_owner_visibility` scope already made
 * another agent's lead a 404). New leads always start as "new"; an edit may only move the status forward. Agents always
 * own what they create and cannot hand a lead over; only admins pick the owner.
 */
class LeadRequest extends FormRequest
{
    private function lead(): ?CrmLead
    {
        return $this->route('lead');
    }

    public function authorize(): bool
    {
        return $this->lead()
            ? $this->user()->can('update', $this->lead())
            : $this->user()->can('create', CrmLead::class);
    }

    /**
     * API PATCH sends only the fields that change: the others keep the lead's current values, so the same rules (and
     * the same forward-only status check) serve the web form and the API.
     */
    protected function prepareForValidation(): void
    {
        if ($this->lead() && $this->routeIs('api.*')) {
            $current = $this->lead()->only(['name', 'company_name', 'email', 'phone', 'crm_source_id', 'crm_campaign_id', 'score', 'status']);
            $this->merge(array_diff_key($current, $this->all()));
        }
    }

    public function rules(): array
    {
        $currentSource = $this->lead()?->crm_source_id;

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            // Only active sources, plus the one the lead already has.
            'crm_campaign_id' => ['nullable', 'integer'],
            'crm_source_id' => ['nullable', 'integer', Rule::exists('crm_sources', 'crm_source_id')
                ->where(fn ($q) => $q->where(fn ($w) => $w->where('is_active', 1)->when($currentSource, fn ($o) => $o->orWhere('crm_source_id', $currentSource))))],
            'score' => ['nullable', 'integer', 'between:0,100'],
        ];

        if ($this->lead()) {
            $rules['status'] = ['required', Rule::in(CrmLead::STATUSES)];
        }

        if ($this->user()->can('reassign', $this->lead() ?? new CrmLead)) {
            $rules['owner_id'] = ['nullable', 'integer', ActiveUser::rule()];
        }

        return $rules;
    }

    /** Status only moves forward, and closing needs at least one logged activity. Checked once the other rules have passed. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $lead = $this->lead();

            // The campaign is looked up through its scoped model (never Rule::exists): only ones the user can see.
            $campaignId = $this->input('crm_campaign_id');
            if ($validator->errors()->isEmpty() && $campaignId && (int) $campaignId !== $lead?->crm_campaign_id
                && ! CrmCampaign::query()->active()->whereKey((int) $campaignId)->exists()) {
                $validator->errors()->add('crm_campaign_id', 'Choose one of your active campaigns.');
            }

            if ($validator->errors()->isNotEmpty() || ! $lead) {
                return;
            }

            $status = $this->input('status');

            if (! $lead->canMoveTo($status)) {
                $validator->errors()->add('status', 'A lead status only moves forward.');
            } elseif ($status !== $lead->status && in_array($status, CrmLead::NEEDS_ACTIVITY, true) && ! $lead->activities()->exists()) {
                $validator->errors()->add('status', 'Log at least one activity before marking this lead as '.CrmLead::statusLabel($status).'.');
            }
        }];
    }

    /** The lead columns, with the owner and the starting status decided here (never taken from an agent's input). */
    public function leadData(): array
    {
        $data = $this->validated();
        $data['score'] = (int) ($data['score'] ?? 0);

        if (! $this->lead()) {
            $data['status'] = 'new';
            $data['owner_id'] = $data['owner_id'] ?? $this->user()->user_id;
        } elseif (array_key_exists('owner_id', $data)) {
            $data['owner_id'] ??= $this->lead()->owner_id;   // an empty owner box keeps the current owner
        }

        return $data;
    }
}
