{{--
  Global search beside the cRc logo. It searches ONLY the module being used (user's request): CRM Desk pages search the
  CRM Desk, every other page the Support Desk. public/js/search.js shows results under the box while typing (GET
  /search?preview=1); Enter opens the results page. data-sync: partial.js redraws it after in-place navigation, so the
  module follows the page.
--}}
@php
    $gsModule = request()->routeIs('crm.*') || (request()->routeIs('search') && request()->query('module') === 'crm') ? 'crm' : 'support';
    $gsName = \App\Http\Controllers\SearchController::MODULES[$gsModule];
@endphp
<form id="global-search" class="gsearch" method="GET" action="{{ route('search') }}" role="search" data-sync autocomplete="off">
    <input type="hidden" name="module" value="{{ $gsModule }}">
    <span class="gs-mod" title="Searching {{ $gsName }}">{{ $gsModule === 'crm' ? 'CRM' : 'Support' }}</span>
    <svg class="gs-glass" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <input type="search" name="q" value="{{ request()->routeIs('search') ? request()->query('q') : '' }}" placeholder="Search {{ $gsName }}…"
           aria-label="Search {{ $gsName }}" title="Search {{ $gsName }} (press / to jump here)" maxlength="100" data-gs-input>
    <div class="gs-drop" data-gs-drop hidden></div>
</form>
