<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\CrmAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A CRM record with an `owner_id`: the ONE place that attaches the owner rule (App\Support\CrmAccess) to a model.
 * A signed-in agent only sees the rows they own (global scope `crm_owner_visibility`, anything else is a 404); admins
 * 
 * and code with nobody signed in are unfiltered.
 *
 * Also gives owner() and a free-text search over the model's $crmSearch columns.
 */
trait CrmOwned
{
    protected static function bootCrmOwned(): void
    {
        static::addGlobalScope('crm_owner_visibility', function (Builder $query) {
            if ($agent = CrmAccess::agent()) {
                CrmAccess::scopeOwned($query, $agent);
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id', 'user_id')->withTrashed();   // keeps a deleted agent's name
    }

    /** Free-text search over the model's $crmSearch columns (each "%term%", escaped). */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';
        $table = $this->getTable();

        return $query->where(function (Builder $q) use ($like, $table) {
            foreach ($this->crmSearch as $column) {
                $q->orWhere($table.'.'.$column, 'like', $like);
            }
        });
    }

    /** Admins and the owner (the same rule as the scope, for one loaded record). */
    public function isVisibleTo(User $user): bool
    {
        return CrmAccess::owns($user, (int) $this->owner_id);
    }
}
