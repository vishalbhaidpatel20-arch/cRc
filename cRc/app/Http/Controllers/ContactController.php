<?php

namespace App\Http\Controllers;

use App\Http\Requests\Contact\ContactRequest;
use App\Models\Contact;
use App\Repositories\Contracts\ContactRepository;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Services\TemplateRenderer;
use App\Support\DeskPage;
use App\Support\UserTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * index/show: any logged-in user (agents may view every contact).
 * Everything else: admin only (see routes/web.php). Contacts are deactivated, never deleted.
 */
class ContactController extends Controller
{
    private const CONTACTED = [
        'today' => 'Contacted today',
        'week' => 'In the last 7 days',
        'month' => 'In the last 30 days',
        'older' => 'Not in the last 30 days',
        'never' => 'Never contacted',
    ];

    public function __construct(
        private readonly ContactRepository $contacts,
        private readonly InteractionRepository $interactions,
        private readonly TicketRepository $tickets,
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->query('status', 'active');

        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $contacted = array_key_exists($text('contacted'), self::CONTACTED) ? $text('contacted') : '';

        $contacts = $this->contacts
            ->listing($request->query('q'), $request->filled('company_id') ? (int) $request->query('company_id') : null, $status, config('crc.per_page'),
                ['phone' => $text('phone'), 'email' => $text('email')] + $this->contactedRange($contacted, UserTime::zone($request)))
            ->withQueryString();

        // Blank contact for the "New contact" pop-up; ?new=1&company_id=3 pre-selects the company.
        $newContact = new Contact(['is_active' => true, 'company_id' => $request->boolean('new') ? $request->query('company_id') : null]);

        return DeskPage::render('contacts.index', [
            'contacts' => $contacts,
            'companies' => $this->contacts->filterCompanies(),   // for the filter
            'status' => $status,
            'contacted' => $contacted,
            'contactedChoices' => self::CONTACTED,
            'newContact' => $newContact,
        ] + $this->formData($newContact) + ['formCompanies' => $this->formData($newContact)['companies']]);
    }

    /** The "last contacted" filter: today starts at midnight on the viewer's own clock. */
    private function contactedRange(string $choice, string $zone): array
    {
        return match ($choice) {
            'today' => ['contacted_after' => now($zone)->startOfDay()->utc()],
            'week' => ['contacted_after' => now()->subDays(7)],
            'month' => ['contacted_after' => now()->subDays(30)],
            'older' => ['contacted_before' => now()->subDays(30)],
            'never' => ['never_contacted' => true],
            default => [],
        };
    }

    public function show(Request $request, Contact $contact, TemplateRenderer $renderer): Response
    {
        $contact->load(['company', 'profile', 'modules']);

        $editData = $request->user()->isAdmin() ? $this->formData($contact) : [];   // for the "Edit contact" pop-up

        return DeskPage::render('contacts.show', $editData + $renderer->panelData($request, $contact, null) + [
            'contact' => $contact,
            'interactionCount' => $this->interactions->countForContact($contact->contact_id),
            'interactions' => $this->interactions->latestForContact($contact->contact_id, 15),
            // Goes through the Ticket global scope: an agent can only link their own tickets.
            'linkableTickets' => $this->tickets->openForCompany($contact->company_id),
        ]);
    }

    public function create(Request $request): Response
    {
        $contact = new Contact(['is_active' => true, 'company_id' => $request->query('company_id')]);

        return DeskPage::render('contacts.form', ['contact' => $contact] + $this->formData($contact));
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        [$data, $moduleIds, $preferredTime] = $this->split($request->contactData());

        $contact = $this->contacts->createWithExtras($data, $moduleIds, $preferredTime);

        // Back to the contacts list, on the page where the new contact sits (ordered by name), highlighted.
        $page = $this->contacts->pageOf($contact->full_name, config('crc.per_page'));

        return redirect()->route('contacts.index', $page > 1 ? ['page' => $page] : [])
            ->with('status', "Contact {$contact->full_name} created.")
            ->with('highlight', $contact->contact_id);
    }

    public function edit(Contact $contact): Response
    {
        $contact->load(['profile', 'modules']);

        return DeskPage::render('contacts.form', ['contact' => $contact] + $this->formData($contact));
    }

    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        [$data, $moduleIds, $preferredTime] = $this->split($request->contactData());

        $this->contacts->updateWithExtras($contact, $data, $moduleIds, $preferredTime);

        return redirect()->route('contacts.show', $contact)->with('status', 'Contact updated.');
    }

    public function toggleActive(Contact $contact): RedirectResponse
    {
        $active = $contact->toggleActive();   // from the HasActiveFlag trait

        return back()->with('status', $active ? 'Contact activated.' : 'Contact deactivated.');
    }

    /** Separates the contact columns from the modules and the profile's preferred time. */
    private function split(array $data): array
    {
        $modules = array_map('intval', $data['modules'] ?? []);
        $time = $data['preferred_time'] ?? null;
        unset($data['modules'], $data['preferred_time']);

        return [$data, $modules, $time];
    }

    /** Only active companies can be chosen, plus the contact's current company when editing. */
    private function formData(Contact $contact): array
    {
        return [
            'companies' => $this->contacts->formCompanies($contact),
            'allModules' => $this->contacts->modules(),
        ];
    }
}
