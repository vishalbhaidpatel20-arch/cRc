<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfileChangeRequest;
use App\Repositories\Contracts\ProfileChangeRepository;
use App\Services\ProfileChanges;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Admins approve or reject what agents want changed in their profiles (routes are behind role:admin). */
class ProfileRequestController extends Controller
{
    public function index(ProfileChangeRepository $requests): \Inertia\Response
    {
        return DeskPage::render('admin.profile-requests', ['requests' => $requests->allPending()]);
    }

    /** The photo an agent is asking for, so it can be seen before approving. */
    public function photo(ProfileChangeRequest $profileRequest): Response
    {
        $path = $profileRequest->proposed()['photo_path'] ?? null;
        abort_unless($path && Storage::exists($path), 404);

        return Storage::response($path, null, ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function approve(Request $request, ProfileChangeRequest $profileRequest, ProfileChanges $changes): RedirectResponse
    {
        $error = $changes->approve($profileRequest, $request->user());

        return redirect()->route('admin.profile-requests.index')
            ->with('status', $error ?? 'Approved. The profile is updated.');
    }

    public function reject(Request $request, ProfileChangeRequest $profileRequest, ProfileChanges $changes): RedirectResponse
    {
        $error = $changes->reject($profileRequest, $request->user());

        return redirect()->route('admin.profile-requests.index')
            ->with('status', $error ?? 'Rejected. The profile stays as it was.');
    }
}
