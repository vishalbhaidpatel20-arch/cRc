<?php

namespace App\Models;

use App\Models\Concerns\CrmOwned;
use App\Models\Concerns\HasActiveFlag;
use Database\Factories\CrmContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A person at a CRM account. Separate from the support desk's contacts (never merged, user's rule). */
class CrmContact extends Model
{
    use CrmOwned;
    use HasActiveFlag;

    /** @use HasFactory<CrmContactFactory> */
    use HasFactory;

    protected $primaryKey = 'crm_contact_id';

    public $timestamps = false;

    /** @var list<string> */
    protected array $crmSearch = ['name', 'email', 'phone', 'whatsapp', 'designation'];

    protected $fillable = ['crm_account_id', 'name', 'email', 'phone', 'whatsapp', 'designation', 'department', 'owner_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_contacted_at' => 'datetime', 'created_at' => 'datetime'];
    }

    /** Unscoped: a visible contact's account always shows its name, even when someone else owns the account. */
    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'crm_account_id', 'crm_account_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(CrmDeal::class, 'crm_contact_id', 'crm_contact_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'crm_contact_id', 'crm_contact_id');
    }
}
