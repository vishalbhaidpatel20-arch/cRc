<?php

namespace App\Models;

use App\Models\Concerns\HasActiveFlag;
use App\Support\CrmNotifications;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['full_name', 'email', 'phone', 'whatsapp_no', 'designation', 'department', 'date_of_birth', 'photo_path', 'password_hash', 'role', 'all_companies', 'is_active', 'created_by'])]
#[Hidden(['password_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasActiveFlag, HasApiTokens, HasFactory, Notifiable, SoftDeletes;   // several traits on one class; HasApiTokens: CRM API tokens (Sanctum)

    public const ROLE_ADMIN = 'admin';

    public const ROLE_AGENT = 'agent';

    protected $table = 'users';

    protected $primaryKey = 'user_id';

    /** The users table only has created_at (no updated_at). */
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'all_companies' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /** Laravel reads the password from this column. NULL until the invite is accepted. */
    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    /** No remember_token column, so "remember me" is not supported. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /** Companies a restricted agent (all_companies = false) may see. */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'user_companies', 'user_id', 'company_id');
    }

    /** The support desk's notifications: everything except the CRM's own (App\Support\CrmNotifications). */
    public function deskNotifications(): MorphMany
    {
        return $this->notifications()->whereNotIn('type', CrmNotifications::TYPES);
    }

    /** The CRM's own notifications, shown only in the CRM bell and on /crm/notifications. */
    public function crmNotifications(): MorphMany
    {
        return $this->notifications()->whereIn('type', CrmNotifications::TYPES);
    }

    /** The current tenant's company, or the platform company outside tenant context. */
    public function companyName(): string
    {
        if (tenancy()->initialized) {
            return (string) tenant('name');
        }

        return (string) config('crc.company_name');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isAgent(): bool
    {
        return $this->role === self::ROLE_AGENT;
    }

    /**
     * A deleted agent is soft-deleted (deleted_at is set, see AccountRemoval): the row and its details stay so history keeps
     * its author and an admin can restore the account, but normal queries, logins and pickers no longer see it.
     */
    public function isRemoved(): bool
    {
        return $this->trashed();
    }

    /** The photo's address (it changes with the file, so browsers never show an old one), or null. */
    public function photoUrl(): ?string
    {
        return $this->photo_path
            ? route('users.photo', ['user' => $this->user_id, 'v' => substr(md5($this->photo_path), 0, 8)])
            : null;
    }

    /** "5 Mar 1995", or null when not set. */
    public function birthday(): ?string
    {
        return $this->date_of_birth ? Carbon::parse($this->date_of_birth)->format('j M Y') : null;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->full_name)))->filter()->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }

    /** Where this user lands after login. */
    public function homeRoute(): string
    {
        if (tenancy()->initialized && tenant('plan') === 'crm') {
            return 'crm.dashboard';
        }

        return $this->isAdmin() ? 'admin.dashboard' : 'agent.dashboard';
    }
}
