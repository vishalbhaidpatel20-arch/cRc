<?php

namespace App\Http\Controllers;

use App\Models\CrmActivity;
use App\Models\Ticket;
use App\Repositories\Contracts\CompanyRepository;
use App\Repositories\Contracts\ContactRepository;
use App\Repositories\Contracts\CrmAccountRepository;
use App\Repositories\Contracts\CrmActivityRepository;
use App\Repositories\Contracts\CrmCampaignRepository;
use App\Repositories\Contracts\CrmContactRepository;
use App\Repositories\Contracts\CrmDealRepository;
use App\Repositories\Contracts\CrmLeadRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Repositories\Contracts\UserRepository;
use App\Support\DeskPage;
use App\Support\UserTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Response;

/**
 * Global search in the header (GET /search?q=&module=support|crm). It searches ONLY the module the user is in (user's
 * request): "support" = the support desk (tickets, companies, contacts, and users for admins), "crm" = the CRM Desk, including its records and planned activities. Support results go through the usual repositories, so the agent
 * visibility scopes apply: an agent only finds what they could open anyway. ?preview=1 returns just the dropdown list.
 */
class SearchController extends Controller
{
    public const MODULES = ['support' => 'Support Desk', 'crm' => 'CRM Desk'];

    private const PREVIEW = 4;   // per group in the dropdown

    private const FULL = 20;     // per group on the results page

    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly CompanyRepository $companies,
        private readonly ContactRepository $contacts,
        private readonly UserRepository $users,
    ) {}

    public function __invoke(Request $request): Response|JsonResponse
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $module = array_key_exists($request->query('module'), self::MODULES) ? $request->query('module') : 'support';
        $preview = $request->boolean('preview');
        $limit = $preview ? self::PREVIEW : self::FULL;

        $groups = mb_strlen($q) < 2 ? [] : ($module === 'crm' ? $this->crm($q, $limit) : $this->support($request, $q, $limit));
        $groups = $this->rank($groups, $q);

        $context = [
            'q' => $q,
            'module' => $module,
            'moduleName' => self::MODULES[$module],
            'groups' => array_filter($groups, fn ($g) => $g['items']->isNotEmpty()),
            'preview' => $preview,
        ];

        return $preview
            ? response()->json(DeskPage::data('search._results', $context))
            : DeskPage::render('search.index', $context);
    }

    /**
     * Autocomplete order (user's request: typing "nee" must suggest Neel first): an item whose name STARTS with the text
     * comes first, then one with a word starting with it, then the rest (a match inside a description). Groups follow
     * their best item (people first on a tie), so "nee" puts Users (Neel Trivedi) above tickets about a "need".
     */
    private function rank(array $groups, string $q): array
    {
        $score = function (array $item) use ($q) {
            $title = mb_strtolower(preg_replace('/^TKT-\d+ · /u', '', $item['title']));
            $q = mb_strtolower($q);
            if (str_starts_with($title, $q)) {
                return 0;
            }

            return preg_match('/(^|[\s\-.,@\/(])'.preg_quote($q, '/').'/u', $title) ? 1 : 2;
        };
        foreach ($groups as $i => $g) {
            $groups[$i]['items'] = $g['items']->map(fn ($it, $k) => $it + ['score' => $score($it), 'pos' => $k])
                ->sortBy([['score', 'asc'], ['pos', 'asc']])->values();
            $groups[$i]['best'] = $groups[$i]['items']->min('score') ?? 9;
            // On a tie, people before things: what someone types is usually a name (Users, Contacts, Companies, then the rest).
            $groups[$i]['order'] = [array_search($g['label'], ['Users', 'Contacts', 'Leads', 'Companies'], true) === false ? 9 : array_search($g['label'], ['Users', 'Contacts', 'Leads', 'Companies'], true), $i];
        }
        usort($groups, fn ($a, $b) => [$a['best'], $a['order']] <=> [$b['best'], $b['order']]);

        return $groups;
    }

    /** @return array<int, array{label: string, more: ?string, items: Collection}> */
    private function support(Request $request, string $q, int $limit): array
    {
        $tickets = $this->tickets->listing(['q' => $q, 'status' => 'all'], $limit);
        $companies = $this->companies->listing($q, 'all', $limit);
        $contacts = $this->contacts->listing($q, null, 'all', $limit);

        $groups = [
            ['label' => 'Tickets', 'more' => route('tickets.index', ['q' => $q, 'status' => 'all']), 'total' => $tickets->total(),
                'items' => collect($tickets->items())->map(fn ($t) => ['title' => $t->ticket_no.' · '.$t->title, 'sub' => $t->company->name.' · '.Ticket::statusLabel($t->status), 'url' => route('tickets.show', $t), 'icon' => 'ticket'])],
            ['label' => 'Companies', 'more' => route('companies.index', ['q' => $q, 'status' => 'all']), 'total' => $companies->total(),
                'items' => collect($companies->items())->map(fn ($c) => ['title' => $c->name, 'sub' => trim(($c->company_code ?? '').' '.($c->city ?? '')), 'url' => route('companies.show', $c), 'icon' => 'company'])],
            ['label' => 'Contacts', 'more' => route('contacts.index', ['q' => $q, 'status' => 'all']), 'total' => $contacts->total(),
                'items' => collect($contacts->items())->map(fn ($c) => ['title' => $c->full_name, 'sub' => trim(($c->company->name ?? '').' · '.($c->email ?? $c->phone ?? ''), ' ·'), 'url' => route('contacts.show', $c), 'icon' => 'contact'])],
        ];

        if ($request->user()->isAdmin()) {
            $users = $this->users->listing($q, $limit);
            $groups[] = ['label' => 'Users', 'more' => route('admin.users.index', ['q' => $q]), 'total' => $users->total(),
                'items' => collect($users->items())->map(fn ($u) => ['title' => $u->full_name, 'sub' => ucfirst($u->role).' · '.$u->email,
                    'url' => $u->isAdmin() ? route('admin.users.index', ['q' => $u->email]) : route('admin.users.show', $u), 'icon' => 'user'])];
        }

        return $groups;
    }

    private function crm(string $q, int $limit): array
    {
        $filters = ['q' => $q];
        $records = [
            'leads' => app(CrmLeadRepository::class)->listing($q, null, null, null, 'active', $limit),
            'accounts' => app(CrmAccountRepository::class)->listing($filters, $limit),
            'contacts' => app(CrmContactRepository::class)->listing($filters, $limit),
            'deals' => app(CrmDealRepository::class)->listing($filters, $limit),
            'campaigns' => app(CrmCampaignRepository::class)->listing($filters, $limit),
        ];
        $icons = ['leads' => 'contact', 'accounts' => 'company', 'contacts' => 'contact', 'deals' => 'deal', 'campaigns' => 'campaign'];
        $groups = [];
        foreach ($records as $slug => $page) {
            $groups[] = ['label' => ucfirst($slug), 'more' => route("crm.$slug.index", $filters), 'total' => $page->total(),
                'items' => $page->getCollection()->map(fn ($row) => ['title' => $row->name, 'sub' => $row->owner?->full_name ?? '',
                    'url' => route("crm.$slug.show", $row), 'icon' => $icons[$slug]])];
        }

        foreach (CrmActivity::PLANNED_KINDS as $slug => $kind) {
            $page = app(CrmActivityRepository::class)->planned($kind, $filters + ['status' => 'all'], UserTime::zone(), $limit);
            $groups[] = ['label' => ucfirst($slug), 'more' => route("crm.$slug.index", $filters + ['status' => 'all']), 'total' => $page->total(),
                'items' => $page->getCollection()->map(fn ($row) => ['title' => $row->title, 'sub' => $row->relatedName() ?? '',
                    'url' => route('crm.activities.show', $row), 'icon' => 'task'])];
        }

        return $groups;
    }
}
