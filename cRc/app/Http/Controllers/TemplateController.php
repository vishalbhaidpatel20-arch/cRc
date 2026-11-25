<?php

namespace App\Http\Controllers;

use App\Models\MessageTemplate;
use App\Repositories\Contracts\MessageTemplateRepository;
use App\Services\TemplateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * index: every logged-in user (agents see active templates only). Everything else: admin only.
 * Templates are deactivated, never deleted. Nothing is ever sent; agents copy the filled-in text.
 */
class TemplateController extends Controller
{
    public function __construct(private TemplateRenderer $renderer, private readonly MessageTemplateRepository $templates) {}

    /** Redirect to the (default, active) list page where this template sits, so its highlighted row is visible. */
    private function listRedirect(MessageTemplate $template)
    {
        $page = $this->templates->pageOf($template, config('crc.per_page'));

        return redirect()->route('templates.index', $page > 1 ? ['page' => $page] : []);
    }

    public function index(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();
        $status = $isAdmin ? $request->query('status', 'active') : 'active';

        $channel = in_array($request->query('channel'), MessageTemplate::CHANNELS, true) ? $request->query('channel') : null;
        $category = in_array($request->query('category'), MessageTemplate::CATEGORIES, true) ? $request->query('category') : null;

        $templates = $this->templates->listing($channel, $category, $status, config('crc.per_page'))->withQueryString();

        return view('templates.index', compact('templates', 'status'));
    }

    public function create(): View
    {
        return view('templates.form', ['template' => new MessageTemplate(['category' => 'general', 'channel' => 'email', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $template = $this->templates->create($this->validated($request) + ['is_active' => true]);

        return $this->listRedirect($template)
            ->with('status', "Template {$template->name} created.")
            ->with('highlight', $template->template_id);
    }

    public function edit(MessageTemplate $template): View
    {
        return view('templates.form', compact('template'));
    }

    public function update(Request $request, MessageTemplate $template): RedirectResponse
    {
        $this->templates->update($template, $this->validated($request, $template));

        return $this->listRedirect($template)
            ->with('status', 'Template updated.')
            ->with('highlight', $template->template_id);
    }

    public function toggleActive(MessageTemplate $template): RedirectResponse
    {
        $active = $template->toggleActive();   // from the HasActiveFlag trait

        return back()->with('status', $active ? 'Template activated.' : 'Template deactivated.');
    }

    private function validated(Request $request, ?MessageTemplate $template = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120',
                // The same name may exist once per channel (email + whatsapp).
                Rule::unique('message_templates', 'name')
                    ->where('channel', $request->input('channel'))
                    ->ignore($template?->template_id, 'template_id')],
            'category' => ['required', Rule::in(MessageTemplate::CATEGORIES)],
            'channel' => ['required', Rule::in(MessageTemplate::CHANNELS)],
            'subject' => ['nullable', 'string', 'max:200', 'required_if:channel,email'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        if ($data['channel'] === 'whatsapp') {
            $data['subject'] = null;   // WhatsApp messages have no subject line
        }

        $unknown = $this->renderer->unknownPlaceholders(($data['subject'] ?? '')."\n".$data['body']);
        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'body' => 'Unknown placeholder(s): '.implode(', ', array_map(fn ($p) => '{{'.$p.'}}', $unknown))
                    .'. Allowed: '.implode(', ', array_map(fn ($p) => '{{'.$p.'}}', array_keys(MessageTemplate::PLACEHOLDERS))).'.',
            ]);
        }

        return $data;
    }
}
