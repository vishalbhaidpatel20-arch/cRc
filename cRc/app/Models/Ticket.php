<?php

namespace App\Models;

use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    public const TOPICS = ['query', 'bug', 'customization'];

    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];

    public const STATUSES = ['open', 'in_progress', 'waiting', 'resolved'];

    /** Final statuses: the work is over. Everything else is open work. */
    public const CLOSED_STATUSES = ['resolved'];

    /** Display name of a status: in_progress => "In progress". */
    public static function statusLabel(string $status): string
    {
        return ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Status only moves forward (open, in progress, waiting, resolved): these are the ones after the current status.
     * Steps may be skipped, nothing goes back, and a resolved ticket has no next status.
     *
     * @return string[]
     */
    public function nextStatuses(): array
    {
        return array_slice(self::STATUSES, array_search($this->status, self::STATUSES, true) + 1);
    }

    /** Keeping the status is always fine; changing it must go forward. */
    public function canMoveTo(string $status): bool
    {
        return $status === $this->status || in_array($status, $this->nextStatuses(), true);
    }

    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true);
    }

    protected $primaryKey = 'ticket_id';

    protected $fillable = [
        'ticket_no', 'company_id', 'contact_id', 'assigned_to', 'topic', 'priority',
        'status', 'title', 'description', 'due_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Agent-only visibility. This is the single place where the rule lives:
     * a logged-in agent only ever sees tickets assigned to them (lists, search,
     * counts and route-model binding all go through it). Admins, and code
     * running with nobody logged in (console, seeders), are not filtered.
     */
    protected static function booted(): void
    {
        // Remember when a ticket was resolved (cleared again if it is reopened): the team progress report counts on it.
        static::saving(function (Ticket $ticket) {
            if ($ticket->isDirty('status')) {
                $ticket->resolved_at = $ticket->status === 'resolved' ? now() : null;
            }
        });

        static::addGlobalScope('agent_visibility', function (Builder $query) {
            $user = Auth::user();

            if ($user && $user->isAgent()) {
                $query->where($query->getModel()->getTable().'.assigned_to', $user->user_id);
            }
        });
    }

    /** Unscoped: the company of a ticket the viewer may see (agents always see their own tickets' companies anyway). */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'company_id')->withoutGlobalScope('agent_visibility');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id', 'contact_id')->withoutGlobalScope('agent_visibility');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to', 'user_id')->withTrashed();   // a resolved ticket keeps its deleted agent
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'ticket_id', 'ticket_id');
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null && ! $this->isClosed() && $this->due_at->isPast();
    }

    /** Open work: anything not closed (open, in progress, waiting). */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('tickets.status', self::CLOSED_STATUSES);
    }

    /** critical, high, medium, low. Combine with ->orderBy('tickets.created_at') for the queue order. */
    public function scopeByPriority(Builder $query): Builder
    {
        return $query->orderByRaw("FIELD(tickets.priority, 'critical', 'high', 'medium', 'low')");
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q
            ->where('tickets.ticket_no', 'like', $like)
            ->orWhere('tickets.title', 'like', $like)
            ->orWhere('tickets.description', 'like', $like));
    }
}
