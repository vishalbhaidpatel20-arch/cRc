<?php

namespace App\Models;

use App\Models\Concerns\CrmOwned;
use App\Models\Concerns\HasActiveFlag;
use Database\Factories\CrmAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A CRM company. Separate from the support desk's companies (never merged, user's rule). */
class CrmAccount extends Model
{
    use CrmOwned;
    use HasActiveFlag;

    /** @use HasFactory<CrmAccountFactory> */
    use HasFactory;

    protected $primaryKey = 'crm_account_id';

    public $timestamps = false;

    /** @var list<string> */
    protected array $crmSearch = ['name', 'industry', 'city', 'email', 'phone', 'website'];

    protected $fillable = ['name', 'industry', 'website', 'email', 'phone', 'city', 'country', 'owner_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'created_at' => 'datetime'];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CrmContact::class, 'crm_account_id', 'crm_account_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(CrmDeal::class, 'crm_account_id', 'crm_account_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'crm_account_id', 'crm_account_id');
    }
}
