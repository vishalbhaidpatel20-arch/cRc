<?php

namespace App\Http\Controllers;

use App\Http\Requests\Template\MessageTemplateRequest;
use App\Models\MessageTemplate;
use App\Repositories\Contracts\MessageTemplateRepository;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * index: every logged-in user (agents see active templates only). Everything else: admin only.
 * Templates are deactivated, never deleted. Nothing is ever sent; agents copy the filled-in text.
 */
class TemplateController extends Controller
{
    public function __construct(private readonly MessageTemplateRepository $templates) {}

    /** Redirect to the (default, active) list page where this template sits, so its highlighted row is visible. */
    private function listRedirect(MessageTemplate $template)
    {
        $page = $this->templates->pageOf($template, config('crc.per_page'));

        return redirect()->route('templates.index', $page > 1 ? ['page' => $page] : []);
    }

    public function index(Request $request): Response
    {
        $isAdmin = $request->user()->isAdmin();
        $status = $isAdmin ? $request->query('status', 'active') : 'active';

        $channel = in_array($request->query('channel'), MessageTemplate::CHANNELS, true) ? $request->query('channel') : null;
        $category = in_array($request->query('category'), MessageTemplate::CATEGORIES, true) ? $request->query('category') : null;

        $templates = $this->templates->listing($channel, $category, $status, config('crc.per_page'))->withQueryString();

        return DeskPage::render('templates.index', compact('templates', 'status'));
    }

    public function create(): Response
    {
        return DeskPage::render('templates.form', ['template' => new MessageTemplate(['category' => 'general', 'channel' => 'email', 'is_active' => true])]);
    }

    public function store(MessageTemplateRequest $request): RedirectResponse
    {
        $template = $this->templates->create($request->templateData() + ['is_active' => true]);

        return $this->listRedirect($template)
            ->with('status', "Template {$template->name} created.")
            ->with('highlight', $template->template_id);
    }

    public function edit(MessageTemplate $template): Response
    {
        return DeskPage::render('templates.form', compact('template'));
    }

    public function update(MessageTemplateRequest $request, MessageTemplate $template): RedirectResponse
    {
        $this->templates->update($template, $request->templateData());

        return $this->listRedirect($template)
            ->with('status', 'Template updated.')
            ->with('highlight', $template->template_id);
    }

    public function toggleActive(MessageTemplate $template): RedirectResponse
    {
        $active = $template->toggleActive();   // from the HasActiveFlag trait

        return back()->with('status', $active ? 'Template activated.' : 'Template deactivated.');
    }
}
