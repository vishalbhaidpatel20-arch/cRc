<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\AccountRemoval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Only admins reach this controller (routes are behind role:admin).
 * There is no public registration: every agent account is created here.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TicketRepository $tickets,
        private readonly InteractionRepository $interactions,
    ) {}

    public function index(Request $request): View
    {
        $users = $this->users
            ->listing(trim((string) $request->query('q')), config('crc.per_page'))
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            // Soft-deleted agents, newest first, for the "Deleted agents" list with its Restore buttons.
            'deleted' => $this->users->deletedAgents(),
            'companies' => Company::active()->orderBy('name')->get(),   // for the pop-up
        ]);
    }

    /**
     * Admin restores a deleted agent: deleted_at is cleared and the account is active again, so they can sign in and appear in
     * lists and pickers. Tickets that went back to the queue are NOT handed back
     * automatically: the admin reassigns what is still needed.
     */
    public function restore(User $user): RedirectResponse
    {
        abort_unless($user->isAgent() && $user->trashed(), 404);

        $this->users->restore($user);

        $page = $this->users->pageOf($user->user_id, config('crc.per_page'));

        return redirect()->route('admin.users.index', $page > 1 ? ['page' => $page] : [])
            ->with('status', "Agent {$user->full_name} restored and can sign in again. Their old tickets stay in the unassigned queue until you reassign them.")
            ->with('highlight', $user->user_id);
    }

    /** Admin deletes an agent (never an admin): see AccountRemoval for what that means. */
    public function destroy(Request $request, User $user, AccountRemoval $removal): RedirectResponse
    {
        abort_unless($user->isAgent() && ! $user->isRemoved(), 404);

        $name = $user->full_name;
        $removal->remove($user, $request->user());

        return redirect()->route('admin.users.index')->with('status', "Agent {$name} deleted. Their open tickets are back in the unassigned queue.");
    }

    /** Admin only: one person's profile, workload and recent work (agents only; admins have no work queue to show). */
    public function show(User $user): View
    {
        abort_unless($user->isAgent(), 404);

        $tickets = $this->tickets->forAgent($user->user_id);
        $week = now()->subDays(7);

        return view('admin.users.show', [
            'agent' => $user->load('companies'),
            'creator' => $user->created_by ? User::withTrashed()->find($user->created_by) : null,
            'tickets' => $tickets,
            'stats' => [
                'open' => $tickets->reject(fn ($t) => $t->isClosed())->count(),
                'overdue' => $tickets->filter->isOverdue()->count(),
                'resolved_week' => $tickets->where('status', 'resolved')->filter(fn ($t) => ($t->resolved_at ?? $t->updated_at)->greaterThanOrEqualTo($week))->count(),
                'resolved_total' => $tickets->where('status', 'resolved')->count(),
            ],
            'conversations' => $this->interactions->latestByUser($user->user_id, 6),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'companies' => Company::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            // unique:users also counts soft-deleted agents (their row keeps the address), so the message says so.
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_no' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'all_companies' => ['required', 'boolean'],
            'companies' => ['exclude_if:all_companies,1', 'required', 'array', 'min:1'],
            'companies.*' => ['integer', 'exists:companies,company_id'],
        ], [
            'email.unique' => 'This email is already used, possibly by a deleted agent (deleted accounts keep their address).',
        ]);

        // The repository forces role "agent": it is never read from the request.
        $agent = $this->users->createAgent([
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'whatsapp_no' => $data['whatsapp_no'] ?? null,
            'designation' => $data['designation'] ?? null,
            'department' => $data['department'] ?? null,
            'password_hash' => $data['password'],
            'all_companies' => (bool) $data['all_companies'],
            'created_by' => $request->user()->user_id,
        ], $data['companies'] ?? []);

        // Back to the list, on the page where the new row sits, with it highlighted.
        $page = $this->users->pageOf($agent->user_id, config('crc.per_page'));

        return redirect()->route('admin.users.index', $page > 1 ? ['page' => $page] : [])
            ->with('status', "Agent {$data['full_name']} created.")
            ->with('highlight', $agent->user_id);
    }
}
