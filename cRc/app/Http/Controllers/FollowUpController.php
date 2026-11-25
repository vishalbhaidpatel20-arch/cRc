<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Repositories\Contracts\FollowUpRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    public function __construct(private readonly FollowUpRepository $followUps, private readonly UserRepository $users) {}

    /** The filters of the list, in the order of the dropdown. */
    public const FILTERS = [
        'pending' => 'Pending (all open)',
        'overdue' => 'Overdue',
        'due' => 'Due today or overdue',
        'today' => 'Due today',
        'upcoming' => 'Upcoming',
        'done' => 'Done',
        'all' => 'All',
    ];

    /** Agents see only their own follow-ups; admins see everyone's (and can narrow to one agent). */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = array_key_exists((string) $request->query('filter'), self::FILTERS) ? $request->query('filter') : 'pending';
        $term = trim((string) $request->query('q'));
        $agent = $request->query('agent');

        // Who may see whose follow-ups is decided here: agents only their own, admins everyone's (or one agent's).
        $assignedTo = ! $user->isAdmin() ? $user->user_id : (ctype_digit((string) $agent) ? (int) $agent : null);

        $followUps = $this->followUps->listing($filter, $term, $assignedTo, config('crc.per_page'))->withQueryString();

        return view('follow-ups.index', [
            'followUps' => $followUps,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'agents' => $user->isAdmin() ? $this->users->agents() : collect(),
        ]);
    }

    /** Only the agent a follow-up belongs to, or an admin, can mark it done. */
    public function done(Request $request, FollowUp $followUp): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || $followUp->assigned_to === $request->user()->user_id, 403);

        $this->followUps->markDone($followUp);

        return back()->with('status', 'Follow-up marked done.');
    }
}
