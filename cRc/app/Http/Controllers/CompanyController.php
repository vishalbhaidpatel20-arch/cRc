<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Repositories\Contracts\CompanyRepository;
use App\Repositories\Contracts\TicketRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * index/show: any logged-in user. Everything else: admin only (see routes/web.php).
 * Companies are never deleted; they are deactivated (is_active).
 */
class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly TicketRepository $tickets,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');

        $filters = [
            'city' => is_string($request->query('city')) ? $request->query('city') : null,
            'industry' => is_string($request->query('industry')) ? $request->query('industry') : null,
        ];

        $companies = $this->companies
            ->listing($request->query('q'), $status, config('crc.per_page'), $filters)
            ->withQueryString();

        return view('companies.index', compact('companies', 'status', 'filters') + ['filterValues' => $this->companies->filterValues()]);
    }

    public function show(Company $company): View
    {
        return view('companies.show', [
            'company' => $company,
            'contacts' => $this->companies->contactsOf($company),
            'tickets' => $this->tickets->allForCompany($company->company_id),
        ]);
    }

    public function create(): View
    {
        return view('companies.form', ['company' => new Company(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($path = $this->storedLogo($request)) {
            $data["logo_path"] = $path;
        }

        $company = $this->companies->createWithCode($data);

        // Back to the list, on the page where the new company sits (list is ordered by name),
        // with the row highlighted so it is obvious it was added.
        $page = $this->companies->pageOf($company->name, config('crc.per_page'));

        return redirect()->route('companies.index', $page > 1 ? ['page' => $page] : [])
            ->with('status', "Company {$company->name} created ({$company->company_code}).")
            ->with('highlight', $company->company_id);
    }

    public function edit(Company $company): View
    {
        return view('companies.form', compact('company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validated($request, $company);
        $newLogo = $this->storedLogo($request);
        if ($newLogo || $request->boolean("remove_logo")) {
            // A new file replaces the old one; the box only removes it.
            if ($company->logo_path) {
                Storage::delete($company->logo_path);
            }
            $data["logo_path"] = $newLogo;
        }

        $this->companies->update($company, $data);

        return redirect()->route('companies.show', $company)->with('status', 'Company updated.');
    }

    public function toggleActive(Company $company): RedirectResponse
    {
        $active = $company->toggleActive();   // from the HasActiveFlag trait

        return back()->with('status', $active ? 'Company activated.' : 'Company deactivated.');
    }

    /** The logo file (served only through companies.logo, so it needs a login and follows the Company scope). */
    public function logo(Company $company): Response
    {
        abort_unless($company->logo_path && Storage::exists($company->logo_path), 404);

        return Storage::response($company->logo_path, null, [
            "Cache-Control" => "private, max-age=86400",
            "X-Content-Type-Options" => "nosniff",
        ]);
    }

    /** Saves an uploaded logo and returns its path, or null when none was sent. */
    private function storedLogo(Request $request): ?string
    {
        return $request->file("logo") ? $request->file("logo")->store("company-logos") : null;
    }

    private function validated(Request $request, ?Company $company = null): array
    {
        $valid = $request->validate([
            "logo" => ["nullable", "image", "mimes:png,jpg,jpeg,webp", "max:2048"],   // no SVG: it can carry scripts
            'name' => ['required', 'string', 'max:150',
                Rule::unique('companies', 'name')->ignore($company?->company_id, 'company_id')],
            'industry' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:80'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        return Arr::except($valid, ['logo', 'remove_logo']);   // the file and the checkbox are handled by store()/update()
    }
}
