{{-- Pin / unpin one row. Expects $type (company, contact, interaction) and $id. public/js/pins.js does the work and keeps
     the pins in this browser only (localStorage): nothing is sent to the server or stored in the database. --}}
<button type="button" class="pin-btn" data-pin="{{ $type }}" data-id="{{ $id }}" aria-pressed="false" aria-label="Pin to top" title="Pin to top">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 3h6l-1 6 4 4v2H6v-2l4-4z"/></svg>
</button>
