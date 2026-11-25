<?php

namespace App\Models;

use App\Models\Concerns\HasActiveFlag;
use App\Support\AgentAccess;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasActiveFlag;   // active() / inactive() scopes, isActive(), toggleActive()
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $primaryKey = 'company_id';

    public $timestamps = false;

    protected $fillable = ['company_code', 'name', 'industry', 'email', 'phone', 'city', 'logo_path', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /** Agents only see companies that have a ticket assigned to them (App\Support\AgentAccess). Admins see all. */
    protected static function booted(): void
    {
        static::addGlobalScope('agent_visibility', function (Builder $query) {
            if ($agent = AgentAccess::agent()) {
                AgentAccess::scopeCompanies($query, $agent);
            }
        });
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'company_id', 'company_id');
    }

    /** URL of the logo (a login-protected route; the Company scope applies), or null when none was uploaded. */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? route('companies.logo', [$this, 'v' => substr(md5($this->logo_path), 0, 8)]) : null;
    }

    /** Tickets of this company (the Ticket scope still applies, so an agent counts only their own). */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'company_id', 'company_id');
    }

    /** Free-text search over name, code, city, industry. */
    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q
            ->where('name', 'like', $like)
            ->orWhere('company_code', 'like', $like)
            ->orWhere('city', 'like', $like)
            ->orWhere('industry', 'like', $like));
    }
}
