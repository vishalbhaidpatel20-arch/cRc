<?php

namespace App\Services;

use App\Jobs\SendProfileChangeNotification;
use App\Models\ProfileChangeRequest;
use App\Models\User;
use App\Repositories\Contracts\ProfileChangeRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * An agent's profile details change only after an admin approves them. One request waits at a time: sending again
 * replaces it with a NEW row, so an admin can never approve values they have not seen.
 */
class ProfileChanges
{
    public function __construct(private readonly ProfileChangeRepository $requests) {}

    /** Of the submitted details, those that differ from what is saved now. */
    public function differences(User $user, array $details): array
    {
        $changes = [];

        foreach (array_intersect_key($details, ProfileChangeRequest::FIELDS) as $field => $value) {
            if ((string) $value !== (string) $user->{$field}) {
                $changes[$field] = $value;
            }
        }

        return $changes;
    }

    /**
     * Puts the wanted changes in front of the admins. Returns "sent", "unchanged" (the same request is already
     * waiting, or there is nothing to ask for) or "withdrawn" (back to the saved values, so the request is dropped).
     */
    public function request(User $agent, array $changes): string
    {
        $waiting = $this->requests->pendingFor($agent->user_id);

        if ($changes === []) {
            $withdrawn = $this->requests->cancelPending($agent->user_id);
            $this->discard($waiting?->proposed()['photo_path'] ?? null, $agent);

            return $withdrawn ? 'withdrawn' : 'unchanged';
        }

        if ($waiting && $waiting->proposed() == $changes) {
            return 'unchanged';
        }

        $request = DB::transaction(function () use ($agent, $changes) {
            $this->requests->cancelPending($agent->user_id);

            return $this->requests->create(['user_id' => $agent->user_id, 'new_values' => $changes, 'status' => 'pending', 'created_at' => now()]);
        });

        $old = $waiting?->proposed()['photo_path'] ?? null;
        if ($old !== ($changes['photo_path'] ?? null)) {
            $this->discard($old, $agent);
        }

        SendProfileChangeNotification::dispatch($request->request_id, 'asked')->afterCommit();

        return 'sent';
    }

    public function cancel(User $agent): void
    {
        $photo = $this->requests->pendingFor($agent->user_id)?->proposed()['photo_path'] ?? null;
        $this->requests->cancelPending($agent->user_id);
        $this->discard($photo, $agent);
    }

    /** Applies the request. Returns why it could not be done, or null when it was. */
    public function approve(ProfileChangeRequest $request, User $admin): ?string
    {
        $replaced = null;

        $error = DB::transaction(function () use ($request, $admin, &$replaced) {
            $agent = User::whereKey($request->user_id)->lockForUpdate()->first();   // a deleted account is not found

            if (! $agent) {
                return 'That account has been deleted.';
            }

            $changes = $request->proposed();

            // Someone else may have taken the address since the agent asked.
            if (isset($changes['email']) && User::withTrashed()->where('email', $changes['email'])->whereKeyNot($agent->user_id)->exists()) {
                return 'The new email is now used by another account. Reject this request.';
            }

            if (! $this->requests->claim($request->request_id, 'approved', $admin->user_id)) {
                return 'That request was already handled or replaced.';
            }

            $replaced = array_key_exists('photo_path', $changes) ? $agent->photo_path : null;
            $agent->update($changes);

            return null;
        });

        if (! $error) {
            if ($replaced && $replaced !== ($request->proposed()['photo_path'] ?? null)) {
                Storage::delete($replaced);
            }

            SendProfileChangeNotification::dispatch($request->request_id, 'reviewed')->afterCommit();
        }

        return $error;
    }

    public function reject(ProfileChangeRequest $request, User $admin): ?string
    {
        if (! $this->requests->claim($request->request_id, 'rejected', $admin->user_id)) {
            return 'That request was already handled or replaced.';
        }

        $this->discard($request->proposed()['photo_path'] ?? null, User::withTrashed()->find($request->user_id));

        SendProfileChangeNotification::dispatch($request->request_id, 'reviewed')->afterCommit();

        return null;
    }

    /** Deletes an uploaded photo that will never be used. */
    private function discard(?string $path, ?User $owner): void
    {
        if ($path && $path !== $owner?->photo_path) {
            Storage::delete($path);
        }
    }
}
