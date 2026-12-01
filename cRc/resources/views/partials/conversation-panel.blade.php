{{--
  "Log a conversation" panel (contact page and ticket page).
  Expects: $action, $anchorUrl, $templates, $selected, $rendered, $renderedAll, and either
  $contactChoices (ticket page: who you spoke with) or $ticketChoices (contact page: optional ticket).
--}}
{{-- A submit from a pop-up on the same page (call or email) must not fill or mark this panel. --}}
@php($fromPopup = (bool) old('_modal'))
@php($errors = $fromPopup ? new \Illuminate\Support\ViewErrorBag : $errors)
@php($typed = fn ($key, $default = null) => $fromPopup ? $default : old($key, $default))
@php($pickedChannel = $typed('channel', $selected?->channel ?? 'call'))
<div id="log-conversation" class="log-panel">
    <h3>Log a conversation</h3>

    <form method="POST" action="{{ $action }}">
        @csrf

        <div class="row3">
            <select name="channel" aria-label="Channel">
                @foreach(\App\Models\Interaction::CHANNELS as $ch)
                    <option value="{{ $ch }}" @selected($pickedChannel === $ch)>{{ \App\Models\Interaction::channelLabel($ch) }}</option>
                @endforeach
            </select>
            <select name="direction" aria-label="Direction">
                @foreach(\App\Models\Interaction::DIRECTIONS as $d)
                    <option value="{{ $d }}" @selected($typed('direction', $selected ? 'outbound' : 'inbound') === $d)>{{ ucfirst($d) }}</option>
                @endforeach
            </select>
            <select name="topic" aria-label="Topic">
                @foreach(\App\Models\Interaction::TOPICS as $tp)
                    <option value="{{ $tp }}" @selected($typed('topic', $selected?->category ?? $defaultTopic ?? 'query') === $tp)>Topic: {{ ucfirst(str_replace('_', ' ', $tp)) }}</option>
                @endforeach
            </select>
        </div>
        @foreach(['channel', 'direction', 'topic'] as $f)@error($f)<div class="error">{{ $message }}</div>@enderror @endforeach

        {{-- Who / which ticket and the ticket status sit side by side. --}}
        <div class="log-two">
            @isset($contactChoices)
                <div>
                    <label for="contact_id">Spoke with</label>
                    <select id="contact_id" name="contact_id" required>
                        @foreach($contactChoices as $c)
                            <option value="{{ $c->contact_id }}" @selected($typed('contact_id', $defaultContactId ?? null) == $c->contact_id)>{{ $c->full_name }}</option>
                        @endforeach
                    </select>
                    @error('contact_id')<div class="error">{{ $message }}</div>@enderror
                </div>
            @endisset

            @isset($ticketChoices)
                <div>
                    <label for="ticket_id">About ticket (optional)</label>
                    <select id="ticket_id" name="ticket_id">
                        <option value="">No ticket</option>
                        @foreach($ticketChoices as $t)
                            <option value="{{ $t->ticket_id }}" data-status="{{ \App\Models\Ticket::statusLabel($t->status) }}" data-next="{{ implode(',', $t->nextStatuses()) }}" @selected($typed('ticket_id') == $t->ticket_id)>{{ $t->ticket_no }}: {{ $t->title }}</option>
                        @endforeach
                    </select>
                    @error('ticket_id')<div class="error">{{ $message }}</div>@enderror
                </div>
            @endisset

            {{-- Optional: change the ticket's status together with the log. Empty = keep it. On the contact page it only
                 applies when a ticket is picked under "About ticket" (the server checks). --}}
            @if(isset($currentStatus) || isset($ticketChoices))
                <div>
                    <label for="ticket_status">Ticket status</label>
                    <select id="ticket_status" name="ticket_status">
                        <option value="">{{ isset($currentStatus) ? 'Keep as '.\App\Models\Ticket::statusLabel($currentStatus) : 'No change' }}</option>
                        {{-- Only later statuses. On the contact page the script below narrows them to the picked ticket. --}}
                        @foreach(isset($currentStatus) ? (new \App\Models\Ticket(['status' => $currentStatus]))->nextStatuses() : array_slice(\App\Models\Ticket::STATUSES, 1) as $s)
                            <option value="{{ $s }}" @selected($typed('ticket_status') === $s)>{{ \App\Models\Ticket::statusLabel($s) }}</option>
                        @endforeach
                    </select>
                    @error('ticket_status')<div class="error">{{ $message }}</div>@enderror
                </div>
                @isset($ticketChoices)
                    <script>
                    (function () {
                        var ticket = document.getElementById('ticket_id');
                        var status = document.getElementById('ticket_status');
                        if (!ticket || !status) { return; }
                        function narrow() {
                            var picked = ticket.options[ticket.selectedIndex];
                            var next = (picked.getAttribute('data-next') || '').split(',');
                            Array.prototype.forEach.call(status.options, function (o) {
                                if (o.value) { o.hidden = o.disabled = next.indexOf(o.value) === -1; }
                            });
                            if (status.selectedOptions[0] && status.selectedOptions[0].disabled) { status.value = ''; }
                            status.disabled = !ticket.value;   // no ticket picked: nothing to change
                            status.options[0].textContent = ticket.value ? 'Keep as ' + picked.getAttribute('data-status') : 'No change';
                        }
                        ticket.addEventListener('change', narrow);
                        narrow();
                    })();
                    </script>
                @endisset
            @endif
        </div>

        {{-- No name: this select is only a helper, it is not submitted. --}}
        <select id="tpl-picker" aria-label="Insert message template" style="margin-top:.6rem">
            <option value="">Insert message template...</option>
            @foreach($templates as $tpl)
                <option value="{{ $tpl->template_id }}"
                        data-body="{{ $renderedAll[$tpl->template_id]['body'] ?? '' }}"
                        data-subject="{{ $renderedAll[$tpl->template_id]['subject'] ?? '' }}"
                        data-channel="{{ $tpl->channel }}"
                        data-topic="{{ $tpl->category }}"
                        @selected($selected?->template_id === $tpl->template_id)>{{ $tpl->name }} ({{ $tpl->channel }})</option>
            @endforeach
        </select>
        <div id="tpl-subject" class="muted" style="font-size:.85rem;margin-top:.3rem">@if($selected && $rendered['subject'])Email subject: {{ $rendered['subject'] }}@endif</div>

        <textarea name="summary" rows="4" required placeholder="What did you discuss?" style="margin-top:.6rem">{{ $typed('summary', $rendered['body'] ?? '') }}</textarea>
        @error('summary')<div class="error">{{ $message }}</div>@enderror

        <details style="margin-top:.5rem">
            <summary class="muted" style="cursor:pointer;font-size:.85rem">Set a different time (default: now)</summary>
            <input name="interaction_at" type="datetime-local" value="{{ $typed('interaction_at') }}" style="margin-top:.4rem;width:auto">
        </details>
        @error('interaction_at')<div class="error">{{ $message }}</div>@enderror

        <div class="log-foot">
            <button class="btn" type="submit">Save log</button>
        </div>
    </form>

    {{-- Without JavaScript the template picker above cannot fill the box; this reloads the page instead. --}}
    <noscript>
        <form method="GET" action="{{ $anchorUrl }}" class="filters">
            <select name="template" style="width:auto">
                <option value="">Use a template</option>
                @foreach($templates as $tpl)<option value="{{ $tpl->template_id }}">{{ $tpl->name }} ({{ $tpl->channel }})</option>@endforeach
            </select>
            <button class="btn outline" type="submit">Fill from template</button>
        </form>
    </noscript>
</div>

<script>
(function () {
    var picker = document.getElementById('tpl-picker');
    if (!picker) { return; }
    picker.addEventListener('change', function () {
        var opt = picker.options[picker.selectedIndex];
        var form = picker.form;
        var note = document.getElementById('tpl-subject');
        if (!opt.value) { if (note) { note.textContent = ''; } return; }
        form.elements['summary'].value = opt.dataset.body || '';
        if (opt.dataset.channel) { form.elements['channel'].value = opt.dataset.channel; }
        if (opt.dataset.topic) { form.elements['topic'].value = opt.dataset.topic; }
        form.elements['direction'].value = 'outbound';
        if (note) { note.textContent = opt.dataset.subject ? 'Email subject: ' + opt.dataset.subject : ''; }
    });
})();
</script>
