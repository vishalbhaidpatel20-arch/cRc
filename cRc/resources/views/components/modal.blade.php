{{--
  Reusable pop-up form (native <dialog>). Usage:
    <a id="new-x-link" data-modal="x-modal" href="{{ route('x.create') }}">+ New x</a>   (works without JavaScript)
    <x-modal id="x-modal" marker="x" title="New x" :action="route('x.store')" submit="Create x" :open="$openModal">
        ...fields...
    </x-modal>
  The pop-up re-opens by itself when a submit from it failed validation (old('_modal') === marker),
  or when $open is true (for example ?new=1 on the list page).
--}}
@props(['id', 'marker', 'title', 'action', 'submit' => 'Create', 'note' => null, 'open' => false, 'wide' => false, 'method' => 'POST'])

@php
    $marker = $marker ?? $id;
    $shouldOpen = $open || ($errors->any() && old('_modal') === $marker);
@endphp
@php
    $isEdit = str_starts_with(strtolower($title), 'edit');
    $icons = [
        'ticket'   => '<path d="M3 9a2 2 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a2 2 0 0 1 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M13 5v14" stroke-dasharray="2 3"/>',
        'contact'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'user'     => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M19 8v6M16 11h6"/>',
        'company'  => '<path d="M4 21V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v16M14 9h5a1 1 0 0 1 1 1v11M3 21h18M8 8h2M8 12h2M8 16h2"/>',
        'template' => '<path d="M5 3h14a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM8 8h8M8 12h8M8 16h5"/>',
        'event'    => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'call'     => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'email'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'edit'     => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'new'      => '<path d="M12 5v14M5 12h14"/>',
    ];
    $kind = collect(['call', 'email', 'ticket', 'contact', 'user', 'company', 'template', 'event'])->first(fn ($k) => str_contains($marker, $k)) ?? ($isEdit ? 'edit' : 'new');
@endphp
<dialog id="{{ $id }}" class="modal fm {{ $wide ? 'wide' : '' }}" aria-labelledby="{{ $id }}-title" @if($shouldOpen) data-open @endif>
    <form method="POST" action="{{ $action }}" class="f" data-modal-form enctype="multipart/form-data">
        @csrf
        @if(strtoupper($method) !== 'POST') @method($method) @endif
        <input type="hidden" name="_modal" value="{{ $marker }}">
        <div class="modal-head fm-head">
            <span class="fm-ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$kind] !!}</svg></span>
            <div class="fm-ttl">
                <h3 id="{{ $id }}-title">{{ $title }}</h3>
                <p>{{ $note ?? ($isEdit ? 'Update the details, then save.' : 'Fill in the details below. Fields marked * are required.') }}</p>
            </div>
            <button type="button" class="modal-x" data-close aria-label="Close">&times;</button>
        </div>

        <div class="fm-body">
            {{ $slot }}
        </div>

        <div class="modal-foot">
            <button type="button" class="btn outline" data-close>Cancel</button>
            <button type="submit" class="btn" data-submit>{{ $submit }}</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    var modal = document.getElementById(@json($id));
    if (!modal || typeof modal.showModal !== 'function') { return; }   // old browser: the link still opens the page
    // Opening from the "+ New ..." / "Edit" link is handled once for the whole page by js/partial.js.

    function open() { if (!modal.open) { modal.showModal(); } }
    // Delegated, so it keeps working when partial.js refreshes the fields inside the pop-up.
    modal.addEventListener('click', function (e) {
        if (e.target === modal || (e.target.closest && e.target.closest('[data-close]'))) { modal.close(); }
    });
    // One click, one record: stop a double submit (partial.js puts the button back after the reply).
    modal.querySelector('[data-modal-form]').addEventListener('submit', function () {
        var b = modal.querySelector('[data-submit]');
        b.dataset.label = b.textContent;
        b.disabled = true; b.textContent = 'Saving...';
    });

    if (modal.hasAttribute('data-open')) { open(); }   // submitted with mistakes (or asked for): show it with the errors
})();
</script>
