<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A lead or a contact taking part in a campaign. Reached only through a visible campaign. */
class CrmCampaignMember extends Model
{
    public const STATUSES = ['added', 'contacted', 'responded'];

    protected $primaryKey = 'crm_campaign_member_id';

    public $timestamps = false;

    protected $fillable = ['crm_campaign_id', 'crm_lead_id', 'crm_contact_id', 'status', 'responded_at'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime', 'created_at' => 'datetime'];
    }

    /** Unscoped: a member's name shows on the campaign page whoever owns the lead or contact. */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'crm_lead_id', 'crm_lead_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'crm_contact_id', 'crm_contact_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function name(): string
    {
        return $this->lead?->name ?? $this->contact?->name ?? '?';
    }
}
