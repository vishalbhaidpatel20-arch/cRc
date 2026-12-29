<?php

namespace App\Http\Controllers;

use App\Http\Requests\Tenant\UpdateDomainRequest;
use App\Http\Requests\TenantRequest;
use App\Models\Tenant;
use App\Services\TenantAccountProvisioner;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class TenantController extends Controller
{
    public function index(): Response
    {
        $tenants = Tenant::query()->with('domains')->latest()->paginate(config('crc.per_page'));

        return DeskPage::render('admin.tenants.index', ['tenants' => $tenants]);
    }

    public function create(): Response
    {
        return DeskPage::render('admin.tenants.create');
    }

    public function editDomain(Tenant $tenant): Response
    {
        return DeskPage::render('admin.tenants.domain', [
            'tenant' => $tenant,
            'domain' => $tenant->domains()->first(),
        ]);
    }

    public function store(TenantRequest $request, TenantAccountProvisioner $accounts): RedirectResponse
    {
        $tenant = Tenant::create([
            'name' => $request->validated('name'),
            'status' => Tenant::STATUS_ACTIVE,
            'plan' => $request->validated('plan'),
        ]);

        $subdomain = (string) $request->validated('subdomain');
        $centralDomain = (string) config('tenancy.central_domain', 'localhost');
        $domain = "{$subdomain}.{$centralDomain}";
        $tenant->createDomain($domain);

        $accounts->createPrimaryAdmin(
            $tenant,
            $request->validated('owner_name'),
            $request->validated('owner_email'),
            $request->validated('password'),
        );

        return redirect()->route('admin.tenants.index')
            ->with('status', "Tenant {$tenant->name} was created at {$domain}. Primary admin username: {$request->validated('owner_email')}.")
            ->with('highlight', $tenant->id);
    }

    public function updateDomain(UpdateDomainRequest $request, Tenant $tenant): RedirectResponse
    {
        $subdomain = (string) $request->validated('subdomain');
        $domainName = "{$subdomain}.".config('tenancy.central_domain', 'localhost');
        $domain = $tenant->domains()->first();

        if ($domain) {
            $domain->domain = $domainName;
            $domain->save();
        } else {
            $tenant->createDomain($domainName);
        }

        return redirect()->route('admin.tenants.index')
            ->with('status', "Domain {$domainName} is configured for {$tenant->name}.")
            ->with('highlight', $tenant->id);
    }
}
