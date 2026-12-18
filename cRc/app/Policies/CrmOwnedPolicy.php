<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared rules for every CRM record with an owner (second line of defence behind the `crm_owner_visibility` scope).
 * Admin: every record. Agent: only the records they own. Handing a record to someone else is admin only.
 * A module's policy extends this and only says what differs (for example, when a record becomes read-only).
 */
abstract class CrmOwnedPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $record): bool
    {
        return $record->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Model $record): bool
    {
        return $this->view($user, $record) && ! $this->isReadOnly($record);
    }

    /** Deactivate / activate (CRM records are never deleted). */
    public function toggle(User $user, Model $record): bool
    {
        return $this->view($user, $record);
    }

    /** Giving a record to another owner is admin only. */
    public function reassign(User $user, ?Model $record = null): bool
    {
        return $user->isAdmin();
    }

    /** Final records (a lost lead, a won deal...) can be seen but not changed. */
    protected function isReadOnly(Model $record): bool
    {
        return false;
    }
}
