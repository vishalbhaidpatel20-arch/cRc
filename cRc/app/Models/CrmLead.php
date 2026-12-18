<?php

namespace App\Models;

use App\Models\Concerns\CrmOwned;
use App\Models\Concerns\HasActiveFlag;
use Database\Factories\CrmLeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmLead extends Model
{
    use CrmOwned;        // owner scope (App\Support\CrmAccess), owner(), search()
    use HasActiveFlag;   // active() / inactive() scopes, isActive(), toggleActive()

    /** @use HasFactory<CrmLeadFactory> */
    use HasFactory;

    /** In order: a lead only moves forward. */
    public const STATUSES = ['new', 'contacted', 'qualified', 'lost'];

    /** Final statuses: the lead is over. */
    public const CLOSED_STATUSES = ['lost'];

    /**
     * Statuses that need at least one logged activity first (from mini-crm: a lead cannot be closed without any
     * recorded contact).
     */
    public const NEEDS_ACTIVITY = ['lost'];

    /** Only a qualified lead can be converted into an account, contact and deal. */
    public const CONVERTIBLE_STATUSES = ['qualified'];

    protected $primaryKey = 'crm_lead_id';

    public $timestamps = false;

    /** @var list<string> */
    protected array $crmSearch = ['name', 'company_name', 'email', 'phone'];

    protected $fillable = [
        'name', 'company_name', 'email', 'phone', 'crm_source_id', 'crm_campaign_id', 'status', 'score', 'owner_id', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'is_active' => 'boolean',
            'converted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** "contacted" gives "Contacted"; "lost" gives "Lost". */
    public static function statusLabel(string $status): string
    {
        return ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Status only moves forward (new, contacted, qualified, lost): these are the ones after the current status.
     * Steps may be skipped, nothing goes back, and a lost lead has no next status.
     *
     * @return string[]
     */
    public function nextStatuses(): array
    {
        return array_slice(self::STATUSES, array_search($this->status ?? 'new', self::STATUSES, true) + 1);
    }

    /** Keeping the status is always fine; changing it must go forward. */
    public function canMoveTo(string $status): bool
    {
        return $status === $this->status || in_array($status, $this->nextStatuses(), true);
    }

    /** Lost or converted: the lead is final and read-only. */
    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true) || $this->isConverted();
    }

    public function isConverted(): bool
    {
        return $this->converted_at !== null;
    }

    public function canBeConverted(): bool
    {
        return ! $this->isConverted() && $this->is_active && in_array($this->status, self::CONVERTIBLE_STATUSES, true);
    }

    /** Unscoped: sources are shared reference data. */
    public function source(): BelongsTo
    {
        return $this->belongsTo(CrmSource::class, 'crm_source_id', 'crm_source_id');
    }

    /** Unscoped: the campaign a visible lead came from always shows its name. */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CrmCampaign::class, 'crm_campaign_id', 'crm_campaign_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function convertedAccount(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'converted_account_id', 'crm_account_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function convertedContact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'converted_contact_id', 'crm_contact_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function convertedDeal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'converted_deal_id', 'crm_deal_id')->withoutGlobalScope('crm_owner_visibility');
    }

    /** Newest first. */
    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'crm_lead_id', 'crm_lead_id')->latest('occurred_at')->latest('crm_activity_id');
    }
}
