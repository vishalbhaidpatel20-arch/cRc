<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * What a signed-in user may see in the CRM Desk: ONE place for the owner rule (same idea as AgentAccess for the support
 * desk). An AGENT only sees the CRM records they own (`owner_id`). Admins, and code with nobody signed in (queue workers,
 * console, seeders), are never filtered. Anything that is not yours is a 404. The global scope is named
 * `crm_owner_visibility` on each CRM model. Raw DB::table() queries and Rule::exists() bypass it: never use them for
 * agent requests.
 */
class CrmAccess
{
    /** The signed-in agent, or null when nothing should be filtered. */
    public static function agent(): ?User
    {
        $user = Auth::user();

        return $user instanceof User && $user->isAgent() ? $user : null;
    }

    /** Only the rows this agent owns. */
    public static function scopeOwned(Builder $query, User $agent): void
    {
        $query->where($query->getModel()->getTable().'.owner_id', $agent->user_id);
    }

    /**
     * Activities: the agent's own (logged by them or planned for them), plus every activity on a lead, account, contact
     * or deal they own.
     */
    public static function scopeActivities(Builder $query, User $agent): void
    {
        $table = $query->getModel()->getTable();
        $owned = fn (string $from, string $key) => fn ($q) => $q->select($key)->from($from)->where('owner_id', $agent->user_id);

        $query->where(fn ($q) => $q
            ->where($table.'.user_id', $agent->user_id)
            ->orWhereIn($table.'.crm_lead_id', $owned('crm_leads', 'crm_lead_id'))
            ->orWhereIn($table.'.crm_account_id', $owned('crm_accounts', 'crm_account_id'))
            ->orWhereIn($table.'.crm_contact_id', $owned('crm_contacts', 'crm_contact_id'))
            ->orWhereIn($table.'.crm_deal_id', $owned('crm_deals', 'crm_deal_id')));
    }

    /** The same rule for a single loaded record (used by the policies). */
    public static function owns(User $user, int $ownerId): bool
    {
        return $user->isAdmin() || $user->user_id === $ownerId;
    }
}
