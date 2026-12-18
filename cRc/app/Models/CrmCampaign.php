<?php

namespace App\Models;

use App\Models\Concerns\CrmOwned;
use App\Models\Concerns\HasActiveFlag;
use Database\Factories\CrmCampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A marketing campaign. Tracking only: sending bulk messages is out of scope (it would need consent handling). */
class CrmCampaign extends Model
{
    use CrmOwned;
    use HasActiveFlag;

    /** @use HasFactory<CrmCampaignFactory> */
    use HasFactory;

    public const CHANNELS = ['email', 'whatsapp', 'sms', 'event', 'social', 'other'];

    public const STATUSES = ['planned', 'active', 'completed', 'cancelled'];

    protected $primaryKey = 'crm_campaign_id';

    public $timestamps = false;

    /** @var list<string> */
    protected array $crmSearch = ['name'];

    protected $fillable = ['name', 'channel', 'status', 'starts_on', 'ends_on', 'budget', 'owner_id', 'is_active'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'budget' => 'decimal:2',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public static function label(string $value): string
    {
        return $value === 'whatsapp' ? 'WhatsApp' : ($value === 'sms' ? 'SMS' : ucfirst($value));
    }

    public function members(): HasMany
    {
        return $this->hasMany(CrmCampaignMember::class, 'crm_campaign_id', 'crm_campaign_id');
    }

    /** Leads that came from this campaign. */
    public function leads(): HasMany
    {
        return $this->hasMany(CrmLead::class, 'crm_campaign_id', 'crm_campaign_id');
    }
}
