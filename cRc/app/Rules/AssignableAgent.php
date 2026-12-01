<?php

namespace App\Rules;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Only active, not deleted agents can receive tickets. Rule::exists ignores SoftDeletes, so deleted_at is checked here.
 */
class AssignableAgent
{
    public static function rule(): Exists
    {
        return Rule::exists('users', 'user_id')->where('role', User::ROLE_AGENT)->where('is_active', 1)->whereNull('deleted_at');
    }
}
