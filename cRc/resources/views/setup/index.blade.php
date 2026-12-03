@extends('layouts.app')
@section('title', 'Setup')

{{-- Setup (SetupController): settings in cards by area. Items without a page yet are placeholders ("coming soon"). --}}
@php
    $icons = [
        'general' => '<rect x="4" y="3" width="10" height="18" rx="1"/><path d="M14 9h5a1 1 0 0 1 1 1v11h-6"/><path d="M8 7h2"/><path d="M8 11h2"/><path d="M8 15h2"/>',
        'security' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'channels' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l1.9-5.4A8.5 8.5 0 1 1 21 11.5z"/>',
        'custom' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'automation' => '<rect x="3" y="4" width="18" height="14" rx="2"/><path d="M3 9h18"/><circle cx="16" cy="14" r="2"/><path d="M7 13h4"/>',
        'data' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        'reports' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'market' => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 13v8h14v-8"/>',
        'developer' => '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
    ];
@endphp

@push('assets')
<style>
    /* Full page width (like the dashboards), cards in even rows (user: "arrange this all properly"). */
    main:has(.setup-grid){max-width:none;padding:0 1.5rem}
    .setup-top{display:flex;align-items:center;gap:1.2rem;flex-wrap:wrap;margin:.4rem 0 1rem}
    .setup-top .setup-key{margin-left:auto;display:flex;align-items:center;gap:.4rem;font-size:.8rem;color:#7b8794}
    .setup-top .setup-key i{width:8px;height:8px;border-radius:50%;background:#cbd2d9}
    .setup-top h2{margin:0;font-size:1.45rem;color:#1F1A5C}
    .setup-search{position:relative;width:min(380px,100%)}
    .setup-search svg{position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#7b8794}
    .setup-search input{width:100%;padding:.6rem .8rem .6rem 2.3rem;border:1px solid #c9cdf5;border-radius:10px;background:#fff;font:inherit;font-size:.92rem;outline:none;transition:border-color .15s,box-shadow .15s}
    .setup-search input:focus{border-color:#5B4BDB;box-shadow:0 0 0 3px #5b4bdb26}
    .setup-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(240px,100%),1fr));gap:1rem;align-items:stretch}
    .setup-card{display:flex;flex-direction:column;background:#fff;border:1px solid #eceef5;border-radius:16px;padding:1rem 1.15rem .8rem;box-shadow:0 1px 3px #1f1a5c0d;transition:box-shadow .15s,transform .15s}
    .setup-card:hover{box-shadow:0 12px 28px -18px #1f1a5c66;transform:translateY(-1px)}
    .setup-card h3{display:flex;align-items:center;gap:.6rem;margin:0 0 .5rem;padding-bottom:.55rem;border-bottom:1px solid #f0f2f6;font-size:.98rem;color:#1f2933}
    .setup-card h3 span{flex:none;width:32px;height:32px;border-radius:9px;display:grid;place-items:center;background:#ece9ff;color:#5B4BDB}
    .setup-card ul{margin:0;padding:0 0 0 2.6rem;list-style:none;display:flex;flex-direction:column;gap:.05rem}
    .setup-card li a,.setup-card li span.soon{display:flex;align-items:center;gap:.45rem;padding:.28rem .4rem;margin-left:-.4rem;border-radius:8px;font-size:.9rem}
    .setup-card li a{color:#1F1A5C;font-weight:600;text-decoration:none}
    .setup-card li a::after{content:"›";margin-left:auto;color:#9aa5b1;font-weight:700}
    .setup-card li a:hover{background:#f3f2ff;color:#5B4BDB}
    .setup-card li span.soon{color:#7b8794;cursor:default}
    .setup-card li span.soon::before{content:"";flex:none;width:6px;height:6px;border-radius:50%;background:#cbd2d9}
    .setup-card .spark{color:#f0a23b}
    .setup-none{display:none;color:#7b8794}
    .setup-grid:not(:has(.setup-card:not([hidden]))) + .setup-none{display:block}
</style>
@endpush

@section('content')
<div class="setup-top">
    <h2>Setup</h2>
    <label class="setup-search">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" placeholder="Search Setup" aria-label="Search Setup" data-setup-search autocomplete="off">
    </label>
    <span class="setup-key"><i></i> Grey items are coming soon</span>
</div>

<div class="setup-grid">
    @foreach($groups as $g)
        <section class="setup-card">
            <h3><span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$g['icon']] !!}</svg></span>{{ $g['title'] }}</h3>
            <ul>
                @foreach($g['items'] as $it)
                    <li data-setup-item="{{ strtolower($g['title'].' '.$it['label']) }}">
                        @if($it['url'])
                            <a href="{{ $it['url'] }}">{{ $it['label'] }}</a>
                        @else
                            <span class="soon" title="{{ $it['label'] }}: coming soon">{{ $it['label'] }}@if(! empty($it['new']))<span class="spark" aria-hidden="true">✦</span>@endif</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
<p class="setup-none">Nothing in Setup matches that.</p>

{{-- Filters the cards while typing (an item matches on its own name or its card's title). Idempotent. --}}
<script>
    (function () {
        if (window.crcSetupSearch) { return; }
        window.crcSetupSearch = true;
        document.addEventListener('input', function (e) {
            if (!e.target.matches || !e.target.matches('[data-setup-search]')) { return; }
            var q = e.target.value.trim().toLowerCase();
            document.querySelectorAll('.setup-card').forEach(function (card) {
                var shown = 0;
                card.querySelectorAll('[data-setup-item]').forEach(function (li) {
                    var ok = !q || li.getAttribute('data-setup-item').indexOf(q) !== -1;
                    li.hidden = !ok;
                    if (ok) { shown++; }
                });
                card.hidden = shown === 0;
            });
        });
    })();
</script>
@endsection
