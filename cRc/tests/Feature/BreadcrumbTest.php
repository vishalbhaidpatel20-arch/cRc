<?php

namespace Tests\Feature\BreadcrumbTest;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Str;

function crumbs(string $html): string
{
    return Str::between($html, '<nav id="crumbs"', '</nav>');
}

test('a ticket shows its company and contact on the way back', function () {
    $company = Company::factory()->create(['name' => 'Acme Traders']);
    $contact = Contact::factory()->create(['company_id' => $company->company_id, 'full_name' => 'Neha Kapoor']);
    $ticket = Ticket::factory()->create(['company_id' => $company->company_id, 'contact_id' => $contact->contact_id, 'ticket_no' => 'TKT-0777']);

    $html = $this->actingAs(User::factory()->admin()->create())->get(route('tickets.show', $ticket))->assertOk()->getContent();
    $path = crumbs($html);

    expect($path)->toMatch('/Dashboard.*Companies.*Acme Traders.*Neha Kapoor.*<span aria-current="page">TKT-0777<\/span>/s');
    $this->assertStringContainsString('href="'.route('companies.show', $company).'"', $path);
    $this->assertStringContainsString('href="'.route('contacts.show', $contact).'"', $path);
});

test('list pages name themselves and the dashboard has no path', function () {
    $this->actingAs(User::factory()->admin()->create());

    foreach ([
        route('companies.index') => 'Companies',
        route('tickets.index', ['status' => 'waiting']) => 'Waiting',
        route('admin.progress') => 'Team progress',
    ] as $url => $current) {
        $this->assertStringContainsString('<span aria-current="page">'.$current.'</span>', crumbs($this->get($url)->assertOk()->getContent()));
    }

    $this->assertStringNotContainsString('<ol>', crumbs($this->get(route('admin.dashboard'))->getContent()));
});

test('the sidebar marks the section being viewed', function () {
    $company = Company::factory()->create();

    $html = $this->actingAs(User::factory()->admin()->create())->get(route('companies.show', $company))->assertOk()->getContent();

    // The page links now live in the left panel: <a class="side-row active" ...><span>icon</span><span class="side-label">Name</span></a>
    $row = fn (string $label) => Str::of($html)->match('/<a [^>]*class="side-row[^"]*"[^>]*>(?:(?!<\/a>).)*?'.$label.'<\/span>\s*<\/a>/s')->toString();

    $this->assertStringContainsString('class="side-row active"', $row('Companies'));
    $this->assertStringContainsString('aria-current="true"', $row('Companies'));
    $this->assertStringNotContainsString('active', $row('Contacts'));
    $this->assertStringNotContainsString('class="side-row', Str::of($html)->before('<aside id="side-menu"'));
    // none left in the header
});
