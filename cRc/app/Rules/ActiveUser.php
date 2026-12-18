<?php

namespace App\Rules;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Any active, not deleted user (admin or agent): who a CRM record or planned item can belong to.
 * Rule::exists ignores SoftDeletes, so deleted_at is checked here. (Tickets use AssignableAgent: agents only.)
 */
class ActiveUser
{
    public static function rule(): Exists
    {
        return Rule::exists('users', 'user_id')->where('is_active', 1)->whereNull('deleted_at');
    }
}
