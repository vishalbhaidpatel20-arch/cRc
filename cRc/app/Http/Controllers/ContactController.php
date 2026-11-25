<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Repositories\Contracts\ContactRepository;
use App\Repositories\Contracts\InteractionRepository;
use App\Repositories\Contracts\TicketRepository;
use App\Services\TemplateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * index/show: any logged-in user (agents may view every contact).
 * Everything else: admin only (see routes/web.php). Contacts are deactivated, never deleted.
 */
class ContactController extends Controller
{
    public function __construct(
        private readonly ContactRepository $contacts,
        private readonly InteractionRepository $interactions,
        private readonly TicketRepository $tickets,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');

        $contacts = $this->contacts
            ->listing($request->query('q'), $request->filled('company_id') ? (int) $request->query('company_id') : null, $status, config('crc.per_page'))
            ->withQueryString();

        // Blank contact for the "New contact" pop-up; ?new=1&company_id=3 pre-selects the company.
        $newContact = new Contact(['is_active' => true, 'company_id' => $request->boolean('new') ? $request->query('company_id') : null]);

        return view('contacts.index', [
            'contacts' => $contacts,
            'companies' => $this->contacts->filterCompanies(),   // for the filter
            'status' => $status,
            'newContact' => $newContact,
        ] + $this->formData($newContact) + ['formCompanies' => $this->formData($newContact)['companies']]);
    }

    public function show(Request $request, Contact $contact, TemplateRenderer $renderer): View
    {
        $contact->load(['company', 'profile', 'modules']);

        $editData = $request->user()->isAdmin() ? $this->formData($contact) : [];   // for the "Edit contact" pop-up

        return view('contacts.show', $editData + $renderer->panelData($request, $contact, null) + [
            'contact' => $contact,
            'interactionCount' => $this->interactions->countForContact($contact->contact_id),
            'interactions' => $this->interactions->latestForContact($contact->contact_id, 15),
            // Goes through the Ticket global scope: an agent can only link their own tickets.
            'linkableTickets' => $this->tickets->openForCompany($contact->company_id),
        ]);
    }

    public function create(Request $request): View
    {
        $contact = new Contact(['is_active' => true, 'company_id' => $request->query('company_id')]);

        return view('contacts.form', ['contact' => $contact] + $this->formData($contact));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $moduleIds, $preferredTime] = $this->split($this->validated($request));

        $contact = $this->contacts->createWithExtras($data, $moduleIds, $preferredTime);

        // Back to the contacts list, on the page where the new contact sits (ordered by name), highlighted.
        $page = $this->contacts->pageOf($contact->full_name, config('crc.per_page'));

        return redirect()->route('contacts.index', $page > 1 ? ['page' => $page] : [])
            ->with('status', "Contact {$contact->full_name} created.")
            ->with('highlight', $contact->contact_id);
    }

    public function edit(Contact $contact): View
    {
        $contact->load(['profile', 'modules']);

        return view('contacts.form', ['contact' => $contact] + $this->formData($contact));
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        [$data, $moduleIds, $preferredTime] = $this->split($this->validated($request, $contact));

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

    private function validated(Request $request, ?Contact $contact = null): array
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'company_id')],
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190',
                Rule::unique('contacts', 'email')->ignore($contact?->contact_id, 'contact_id')],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_no' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'business_name' => ['nullable', 'string', 'max:150'],
            'product_role' => ['required', Rule::in(Contact::PRODUCT_ROLES)],
            'preferred_channel' => ['required', Rule::in(Contact::CHANNELS)],
            'preferred_time' => ['nullable', 'string', 'max:40'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['integer', Rule::exists('product_modules', 'module_id')],
        ]);

        $data['is_primary'] = $request->boolean('is_primary');

        return $data;
    }
}
