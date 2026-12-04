<?php

namespace App\Jobs;

use App\Models\ProfileChangeRequest;
use App\Models\User;
use App\Notifications\ProfileChangeRequested;
use App\Notifications\ProfileChangeReviewed;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * "asked": tells every active admin that an agent wants a profile change (only if it is still waiting).
 * "reviewed": tells the agent what the admin decided.
 */
class SendProfileChangeNotification implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 3;

    public function __construct(
        public int $requestId,
        public string $event,
    ) {
        $this->onQueue('notifications');
    }

    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function uniqueId(): string
    {
        return "profile:{$this->requestId}:{$this->event}";
    }

    public function handle(): void
    {
        $request = ProfileChangeRequest::find($this->requestId);
        $agent = $request ? User::find($request->user_id) : null;

        if (! $agent || ! $agent->isActive()) {
            return;
        }

        if ($this->event === 'asked' && $request->status === 'pending') {
            Notification::send(User::where('role', User::ROLE_ADMIN)->active()->get(), new ProfileChangeRequested($agent));
        } elseif ($this->event === 'reviewed' && in_array($request->status, ['approved', 'rejected'], true)) {
            $agent->notify(new ProfileChangeReviewed($request->status, User::withTrashed()->find($request->reviewed_by)?->full_name));
        }
    }

    public function failed(Throwable $e): void
    {
        Log::error('Profile change notification failed', [
            'request_id' => $this->requestId,
            'event' => $this->event,
            'error' => $e->getMessage(),
        ]);
    }
}
