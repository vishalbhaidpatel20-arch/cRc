<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\DeleteAccountRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use App\Repositories\Contracts\ProfileChangeRepository;
use App\Services\AccountRemoval;
use App\Services\ProfileChanges;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * "My profile": everyone sees and edits their own details (always the signed-in user, never an id from the request).
 * An admin's changes are saved at once; an agent's details wait for an admin (ProfileChanges). A password change is
 * the user's own security matter and is saved at once for both. Deleting the account is for agents only.
 */
class AccountController extends Controller
{
    public function __construct(private readonly ProfileChangeRepository $requests) {}

    public function show(): \Inertia\Response|Response
    {
        $context = $this->profile(auth()->user());
        if (request()->header('X-Desk-Profile')) {
            return response()->json(DeskPage::data('account.show', $context))->header('Cache-Control', 'no-store');
        }

        return DeskPage::render('account.show', $context);
    }

    public function update(UpdateProfileRequest $request, ProfileChanges $changes): RedirectResponse
    {
        $user = $request->user();
        $data = $request->profileData();
        $back = redirect()->route('account.show');
        $waiting = $user->isAgent() ? $this->requests->pendingFor($user->user_id)?->proposed() ?? [] : [];

        if ($request->file('photo')) {
            $data['photo_path'] = $request->file('photo')->store('user-photos');
        } elseif ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        } elseif (array_key_exists('photo_path', $waiting)) {
            $data['photo_path'] = $waiting['photo_path'];   // sending again keeps the photo that is waiting
        }

        if ($user->isAdmin()) {
            $old = $user->photo_path;
            $user->update($data);

            if ($old && $old !== $user->photo_path) {
                Storage::delete($old);
            }

            return $back->with('status', 'Profile saved.');
        }

        $messages = [];

        if (isset($data['password_hash'])) {
            $user->update(['password_hash' => $data['password_hash']]);
            $messages[] = 'Password changed.';
        }

        $messages[] = match ($changes->request($user, $changes->differences($user, $data))) {
            'sent' => 'Your changes were sent to an admin. Your profile updates when they are approved.',
            'withdrawn' => 'Your waiting request was withdrawn.',
            default => $messages === [] ? 'Nothing new to send.' : null,
        };

        return $back->with('status', implode(' ', array_filter($messages)));
    }

    public function cancelRequest(Request $request, ProfileChanges $changes): RedirectResponse
    {
        $changes->cancel($request->user());

        return redirect()->route('account.show')->with('status', 'Your request was cancelled.');
    }

    /** A staff photo, for its owner and for admins. */
    public function photo(Request $request, User $user): Response
    {
        abort_unless($request->user()->isAdmin() || $request->user()->is($user), 404);
        abort_unless($user->photo_path && Storage::exists($user->photo_path), 404);

        return Storage::response($user->photo_path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function profile(User $user): array
    {
        return ['user' => $user, 'pending' => $user->isAgent() ? $this->requests->pendingFor($user->user_id) : null];
    }

    /** The password is checked by DeleteAccountRequest before this runs. */
    public function destroy(DeleteAccountRequest $request, AccountRemoval $removal): RedirectResponse
    {
        $user = $request->user();

        $removal->remove($user, $user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => 'Your account has been deleted.']);
    }
}
