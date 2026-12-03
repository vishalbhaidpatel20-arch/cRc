{{-- Search results, grouped. Used by the header dropdown (?preview=1, without the layout) and the results page. --}}
@php
    $icons = [
        'ticket' => '<path d="M15 5v2"/><path d="M15 11v2"/><path d="M15 17v2"/><path d="M5 5h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4V7a2 2 0 0 1 2-2"/>',
        'company' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4"/><path d="M8 7h.01"/><path d="M12 7h.01"/><path d="M16 7h.01"/><path d="M8 11h.01"/><path d="M12 11h.01"/><path d="M16 11h.01"/>',
        'contact' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
        'user' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'deal' => '<path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'task' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="m9 15 2 2 4-4"/>',
        'campaign' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
    ];
    // The typed text in bold inside a suggestion (escaped first, so nothing in the data becomes HTML).
    $mark = function (?string $text) use ($q) {
        $safe = e((string) $text);
        if (mb_strlen($q) < 2) {
            return $safe;
        }

        return preg_replace('/'.preg_quote(e($q), '/').'/iu', '<mark>$0</mark>', $safe);
    };
@endphp
<div class="gs-results" data-module="{{ $module }}">
    @if(mb_strlen($q) < 2)
        <p class="gs-empty">Type at least 2 letters to search {{ $moduleName }}.</p>
    @elseif(empty($groups))
        <p class="gs-empty">Nothing in {{ $moduleName }} matches “{{ $q }}”.</p>
    @else
        @foreach($groups as $g)
            <div class="gs-group">
                <div class="gs-head"><span>{{ $g['label'] }}</span>@if($g['total'] > $g['items']->count() && $g['more'])<a href="{{ $g['more'] }}">All {{ $g['total'] }}</a>@endif</div>
                @foreach($g['items'] as $it)
                    <a class="gs-item" href="{{ $it['url'] }}">
                        <span class="gs-ic gs-{{ $it['icon'] }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$it['icon']] !!}</svg></span>
                        <span class="gs-tx"><b>{!! $mark($it['title']) !!}</b>@if($it['sub'])<small>{!! $mark($it['sub']) !!}</small>@endif</span>
                    </a>
                @endforeach
            </div>
        @endforeach
        @if($preview)
            <a class="gs-all" href="{{ route('search', ['q' => $q, 'module' => $module]) }}">See all results in {{ $moduleName }} &rarr;</a>
        @endif
    @endif
</div>
