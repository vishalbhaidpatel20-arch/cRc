{{--
  Left icon rail, always visible on signed-in pages, beside the content (not in the header), centred under the header logo.
  Two buttons, "Modules" then "Tickets". "Modules" opens a strip that slides out from just below the navbar (every product
  module with its logo, partials/module-icon): a "manual" popover that only its button closes. "Tickets" is a <details>:
  the ticket statuses (links to the filtered list, in the colours of the status pills) open right under the button.
  data-sync: partial.js redraws the rail after an in-place navigation; public/js/sidebar.js re-opens what was open and
  marks the active tile. $sideModules comes from AppServiceProvider.
--}}
@php
    $sideActive = request()->routeIs('tickets.index') ? request()->query('status', 'open') : null;
    $sideModulesActive = request()->routeIs('admin.modules.*');
    $sideLinks = [
        // list
        ['status' => 'all', 'short' => 'All', 'label' => 'All tickets',
         'icon' => '<path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>'],
        // ticket stub
        ['status' => 'open', 'short' => 'Open', 'label' => 'Open tickets',
         'icon' => '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/>'],
        // turning arrows
        ['status' => 'in_progress', 'short' => 'In progress', 'label' => 'In progress tickets',
         'icon' => '<path d="M20 12a8 8 0 0 1-14 5.3"/><path d="M4 12a8 8 0 0 1 14-5.3"/><path d="M18 3v4h-4"/><path d="M6 21v-4h4"/>'],
        // clock
        ['status' => 'waiting', 'short' => 'Waiting', 'label' => 'Waiting tickets',
         'icon' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>'],
        // check in a circle
        ['status' => 'resolved', 'short' => 'Resolved', 'label' => 'Resolved tickets',
         'icon' => '<circle cx="12" cy="12" r="8.5"/><path d="m8.3 12.3 2.6 2.6 4.8-5"/>'],
    ];
@endphp
<aside id="side-menu" class="side-menu" aria-label="Tickets and modules" data-sync>
    <button type="button" @class(['side-link', 'side-toggle', 'side-modules', 'active' => $sideModulesActive])
            popovertarget="side-panel-modules" title="Show all modules">
        <span class="side-ico">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
        </span>
        <span class="side-label">Modules</span>
    </button>
    <div id="side-panel-modules" class="side-panel" popover="manual">
        <div class="side-panel-head"><strong>All</strong></div>
        <button type="button" class="side-scroll" data-side-scroll="-1" aria-label="Scroll modules left" title="Scroll left">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
        </button>
        <div class="side-module-grid">
            @forelse($sideModules as $module)
                <div class="side-module">
                    @include('partials.module-icon', ['name' => $module->name])
                    <span>{{ $module->name }}</span>
                </div>
            @empty
                <span class="muted">No modules yet.</span>
            @endforelse
        </div>
        <button type="button" class="side-scroll" data-side-scroll="1" aria-label="Scroll modules right" title="Scroll right">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
        </button>
    </div>

    {{-- Tickets opens in place: its statuses drop down right under the button (<details>, so no JavaScript needed). --}}
    <details id="side-tickets" class="side-group">
    <summary @class(['side-link', 'side-toggle', 'active' => $sideActive !== null]) data-side-toggle="tickets" title="Show ticket statuses">
        <span class="side-ico">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/></svg>
        </span>
        <span class="side-label">Tickets</span>
    </summary>
    <div id="side-panel-tickets" class="side-sub">
            @foreach($sideLinks as $link)
                <a @class(['side-link', 'st-'.$link['status'], 'active' => $sideActive === $link['status']])
                   href="{{ route('tickets.index', ['status' => $link['status']]) }}"
                   data-side-status="{{ $link['status'] }}" data-swap-main
                   aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}"
                   @if($sideActive === $link['status']) aria-current="page" @endif>
                    <span class="side-ico">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $link['icon'] !!}</svg>
                    </span>
                    <span class="side-label" aria-hidden="true">{{ $link['short'] }}</span>
                </a>
            @endforeach
    </div>
    </details>
</aside>
