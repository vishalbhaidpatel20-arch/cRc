<?php

namespace App\Models;

use App\Models\Concerns\CrmOwned;
use App\Models\Concerns\HasActiveFlag;
use Database\Factories\CrmDealFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmDeal extends Model
{
    use CrmOwned;
    use HasActiveFlag;

    /** @use HasFactory<CrmDealFactory> */
    use HasFactory;

    /** In pipeline order: a deal only moves forward. */
    public const STAGES = ['qualified', 'proposal', 'negotiation', 'won', 'lost'];

    public const OPEN_STAGES = ['qualified', 'proposal', 'negotiation'];

    /** Final: won and lost. A lost deal needs a reason. */
    public const CLOSED_STAGES = ['won', 'lost'];

    /** The usual chance (%) for a stage, used when none is given. */
    public const STAGE_CHANCE = ['qualified' => 20, 'proposal' => 50, 'negotiation' => 75, 'won' => 100, 'lost' => 0];

    protected $primaryKey = 'crm_deal_id';

    public $timestamps = false;

    /** @var list<string> */
    protected array $crmSearch = ['name'];

    protected $fillable = [
        'name', 'crm_account_id', 'crm_contact_id', 'crm_lead_id', 'stage', 'amount', 'chance', 'expected_close',
        'owner_id', 'is_active', 'lost_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'chance' => 'integer',
            'expected_close' => 'date',
            'closed_at' => 'datetime',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public static function stageLabel(string $stage): string
    {
        return ucfirst($stage);
    }

    /** Stages after the current one (won and lost are final). @return string[] */
    public function nextStages(): array
    {
        if ($this->isClosed()) {
            return [];
        }

        return array_slice(self::STAGES, array_search($this->stage ?? 'qualified', self::STAGES, true) + 1);
    }

    public function canMoveTo(string $stage): bool
    {
        return $stage === $this->stage || in_array($stage, $this->nextStages(), true);
    }

    public function isClosed(): bool
    {
        return in_array($this->stage, self::CLOSED_STAGES, true);
    }

    /** amount x chance: what the deal is worth to the pipeline today. */
    public function weightedAmount(): float
    {
        return round((float) $this->amount * $this->chance / 100, 2);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('crm_deals.stage', self::OPEN_STAGES);
    }

    /** Unscoped: a visible deal always shows its account and contact names. */
    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'crm_account_id', 'crm_account_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'crm_contact_id', 'crm_contact_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'crm_lead_id', 'crm_lead_id')->withoutGlobalScope('crm_owner_visibility');
    }

    /** Newest first. */
    public function stageHistory(): HasMany
    {
        return $this->hasMany(CrmDealStageChange::class, 'crm_deal_id', 'crm_deal_id')->latest('changed_at')->latest('crm_deal_stage_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'crm_deal_id', 'crm_deal_id');
    }
}
