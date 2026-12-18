<?php

namespace App\Models;

use App\Support\CrmAccess;
use Database\Factories\CrmActivityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One CRM activity. Two uses of one table (the CRM plan):
 *  - a LOG entry (status "done" from the start: a call, email, meeting or note logged on a lead), never edited;
 *  - PLANNED work (Tasks, Meetings and Calls pages: status "open" with a due time), editable while open, then marked
 *    done or cancelled, after which it is final.
 * Nothing is ever deleted. `user_id` is the author of a log entry and the person a planned item is for.
 */
class CrmActivity extends Model
{
    /** @use HasFactory<CrmActivityFactory> */
    use HasFactory;

    /** Kinds for the lead's activity log. */
    public const KINDS = ['call', 'email', 'meeting', 'note'];

    /** Kinds of planned work, each with its own sidebar page: page slug => kind. */
    public const PLANNED_KINDS = ['tasks' => 'task', 'meetings' => 'meeting', 'calls' => 'call'];

    public const STATUSES = ['open', 'done', 'cancelled'];

    public const OUTCOMES = ['connected', 'no_answer', 'voicemail'];

    protected $primaryKey = 'crm_activity_id';

    public $timestamps = false;

    protected $fillable = [
        'crm_lead_id', 'crm_account_id', 'crm_contact_id', 'crm_deal_id', 'user_id', 'kind', 'title', 'body',
        'due_at', 'duration_minutes', 'status', 'outcome', 'occurred_at', 'remind_minutes', 'reminded_at',
    ];

    /** Reminder choices (minutes before due), like the support calendar's. */
    public const REMINDERS = [0 => 'At the time', 10 => '10 minutes before', 30 => '30 minutes before', 60 => '1 hour before', 1440 => '1 day before'];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'occurred_at' => 'datetime',
            'reminded_at' => 'datetime',
            'duration_minutes' => 'integer',
            'remind_minutes' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** Agents see their own activities and those on the CRM records they own (App\Support\CrmAccess). */
    protected static function booted(): void
    {
        static::addGlobalScope('crm_owner_visibility', function (Builder $query) {
            if ($agent = CrmAccess::agent()) {
                CrmAccess::scopeActivities($query, $agent);
            }
        });
    }

    public static function label(string $value): string
    {
        return ucfirst(str_replace('_', ' ', $value));
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->due_at !== null && $this->due_at->isPast();
    }

    /** What it is about, for lists: the first linked record's name. */
    public function relatedName(): ?string
    {
        return $this->deal?->name ?? $this->contact?->name ?? $this->account?->name ?? $this->lead?->name;
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('crm_activities.status', 'open');
    }

    /** Unscoped links: a visible activity always shows what it is about. */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(CrmLead::class, 'crm_lead_id', 'crm_lead_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmAccount::class, 'crm_account_id', 'crm_account_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'crm_contact_id', 'crm_contact_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'crm_deal_id', 'crm_deal_id')->withoutGlobalScope('crm_owner_visibility');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id')->withTrashed();
    }
}
