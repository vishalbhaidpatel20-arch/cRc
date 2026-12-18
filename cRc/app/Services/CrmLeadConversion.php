<?php

namespace App\Services;

use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Converts a qualified lead into a contact at a new or existing account, plus an optional deal, in one transaction.
 * The lead row is locked first, so two clicks (or two tabs) cannot convert it twice. The new records belong to the
 * lead's owner. Afterwards the lead is read-only and points at what it became.
 */
class CrmLeadConversion
{
    public function __construct(private readonly CrmDealStages $stages, private readonly CrmNotifier $notifier) {}

    /**
     * @param  array<string, mixed>  $input  validated ConvertLeadRequest input
     * @return array{account: CrmAccount, contact: CrmContact, deal: ?CrmDeal}
     */
    public function convert(CrmLead $lead, array $input, User $by): array
    {
        $made = DB::transaction(function () use ($lead, $input, $by) {
            $locked = CrmLead::query()->whereKey($lead->crm_lead_id)->lockForUpdate()->firstOrFail();
            if (! $locked->canBeConverted()) {
                throw ValidationException::withMessages(['lead' => 'This lead has already been converted or is not qualified.']);
            }

            $owner = $locked->owner_id;

            $account = $input['account_mode'] === 'existing'
                ? CrmAccount::query()->whereKey((int) $input['crm_account_id'])->firstOrFail()
                : CrmAccount::create(['name' => $input['account_name'], 'owner_id' => $owner, 'is_active' => true]);

            $contact = CrmContact::create([
                'crm_account_id' => $account->crm_account_id,
                'name' => $input['contact_name'],
                'email' => $input['contact_email'] ?? $locked->email,
                'phone' => $input['contact_phone'] ?? $locked->phone,
                'owner_id' => $owner,
                'is_active' => true,
            ]);

            $deal = null;
            if (! empty($input['create_deal'])) {
                $deal = $this->stages->create([
                    'name' => $input['deal_name'],
                    'crm_account_id' => $account->crm_account_id,
                    'crm_contact_id' => $contact->crm_contact_id,
                    'crm_lead_id' => $locked->crm_lead_id,
                    'stage' => 'qualified',
                    'amount' => (float) ($input['deal_amount'] ?? 0),
                    'chance' => CrmDeal::STAGE_CHANCE['qualified'],
                    'expected_close' => $input['deal_expected_close'] ?? null,
                    'owner_id' => $owner,
                    'is_active' => true,
                ], $by);
            }

            $locked->forceFill([
                'converted_at' => now()->utc(),
                'converted_account_id' => $account->crm_account_id,
                'converted_contact_id' => $contact->crm_contact_id,
                'converted_deal_id' => $deal?->crm_deal_id,
            ])->save();

            return ['account' => $account, 'contact' => $contact, 'deal' => $deal];
        });

        $this->notifier->teamActivity('lead_converted', 'lead', $lead, $by);   // after the commit: never for a conversion that rolled back

        return $made;
    }
}
