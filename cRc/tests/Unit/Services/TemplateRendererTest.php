<?php

use App\Models\Company;
use App\Models\Contact;
use App\Models\MessageTemplate;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TemplateRenderer;

beforeEach(function () {
    $this->r = new TemplateRenderer;
});

it('replaces known placeholders', function () {
    expect($this->r->render('Hi {{name}} from {{company}}', ['name' => 'Asha', 'company' => 'Initech']))
        ->toBe('Hi Asha from Initech');
});

it('tolerates whitespace inside the braces', function (string $text) {
    expect($this->r->render($text, ['name' => 'Asha']))->toBe('Hi Asha');
})->with(['Hi {{ name }}', 'Hi {{   name}}']);

it('lets the same placeholder repeat', function () {
    expect($this->r->render('{{name}}, {{name}}', ['name' => 'Asha']))->toBe('Asha, Asha');
});

it('leaves unknown and unavailable placeholders as written', function () {
    expect($this->r->render('Re {{ticket_no}} {{nickname}}', ['ticket_no' => null, 'name' => 'x']))->toBe('Re {{ticket_no}} {{nickname}}')
        ->and($this->r->render('Re {{ticket_no}}', ['ticket_no' => '']))->toBe('Re {{ticket_no}}');
});

it('inserts values literally and never expands them again', function () {
    expect($this->r->render('Hi {{name}}', ['name' => '{{agent_name}}', 'agent_name' => 'Boss']))->toBe('Hi {{agent_name}}');
});

it('does not evaluate anything', function () {
    expect($this->r->render('{{name}} {{ system("x") }} <?php echo 1; ?> {!! 1+1 !!}', ['name' => '<b>x</b>']))
        ->toBe('<b>x</b> {{ system("x") }} <?php echo 1; ?> {!! 1+1 !!}');
});

it('keeps text without placeholders unchanged', function () {
    expect($this->r->render("Plain {text}\nwith { braces }", ['name' => 'x']))->toBe("Plain {text}\nwith { braces }");
});

it('lists the placeholders in a text once', function () {
    expect($this->r->placeholdersIn('{{name}} {{ ticket_no }} {{name}}'))->toBe(['name', 'ticket_no'])
        ->and($this->r->placeholdersIn('nothing here'))->toBe([]);
});

it('finds unknown placeholders against the allowed list', function () {
    expect($this->r->unknownPlaceholders('{{name}} {{nickname}}'))->toBe(['nickname'])
        ->and($this->r->unknownPlaceholders('{{name}} {{company}} {{ticket_no}} {{ticket_title}} {{agent_name}}'))->toBe([]);
});

test('the allowed list is exactly the documented set', function () {
    expect(array_keys(MessageTemplate::PLACEHOLDERS))->toBe(['name', 'company', 'ticket_no', 'ticket_title', 'agent_name'])
        ->and(MessageTemplate::token('name'))->toBe('{{name}}');
});

test('variables come from the contact, ticket and agent', function () {
    $company = Company::factory()->create(['name' => 'Initech']);
    $contact = Contact::factory()->for($company)->create(['full_name' => 'Peter G']);
    $ticket = Ticket::factory()->create(['contact_id' => $contact->contact_id, 'title' => 'Jam', 'ticket_no' => 'TKT-0042']);
    $agent = User::factory()->agent()->create(['full_name' => 'Anna']);

    expect($this->r->variables($agent, $contact->load('company'), $ticket))
        ->toBe(['name' => 'Peter G', 'company' => 'Initech', 'ticket_no' => 'TKT-0042', 'ticket_title' => 'Jam', 'agent_name' => 'Anna'])
        ->and($this->r->variables($agent, null, null))
        ->toBe(['name' => null, 'company' => null, 'ticket_no' => null, 'ticket_title' => null, 'agent_name' => 'Anna']);
});

test('renderTemplate fills subject and body and keeps a null subject', function () {
    $contact = Contact::factory()->create(['full_name' => 'Peter G'])->load('company');
    $agent = User::factory()->agent()->create(['full_name' => 'Anna']);

    $email = MessageTemplate::factory()->create(['subject' => 'Hello {{name}}', 'body' => 'From {{agent_name}}']);
    $wa = MessageTemplate::factory()->whatsapp()->create(['body' => 'Hi {{name}}']);

    expect($this->r->renderTemplate($email, $agent, $contact, null))->toBe(['subject' => 'Hello Peter G', 'body' => 'From Anna'])
        ->and($this->r->renderTemplate($wa, $agent, $contact, null))->toBe(['subject' => null, 'body' => 'Hi Peter G']);
});
