{{--
  The two pop-ups behind "Call" and "Email" on an active contact's page. A browser cannot know whether a call happened,
  so Call opens the dialer AND this form, to be saved when the call is over. Email is written and sent from here and is
  logged by the server once it has gone. Expects: $contact, $linkableTickets, $templates, $renderedAll.
--}}
@php($mine = fn ($marker, $key) => old('_modal') === $marker ? old($key) : null)
@php($testMail = config('mail.default') === 'log')

<x-modal id="call-log-modal" marker="call-log" title="Save this call" :action="route('contacts.interactions.store', $contact)" submit="Save in log"
         note="Write it down when the call is over. If you did not get through, say so, or press Cancel to save nothing.">
    <input type="hidden" name="channel" value="call">
    <input type="hidden" name="direction" value="outbound">
    @include('contacts._reach-about', ['marker' => 'call-log'])
    <label for="call-summary">What did you discuss?</label>
    <textarea id="call-summary" name="summary" rows="4" required maxlength="5000">{{ $mine('call-log', 'summary') }}</textarea>
    @if(old('_modal') === 'call-log')@error('summary')<div class="error">{{ $message }}</div>@enderror @endif
</x-modal>

<x-modal id="email-modal" marker="email" title="Send email" :action="route('contacts.email.send', $contact)" submit="Send email" wide
         :note="$testMail ? 'Test mode: mail is not set up yet, so nothing will really be delivered.' : 'Replies come to '.auth()->user()->email.'.'">
    <div class="muted" style="margin-bottom:.6rem">To: {{ $contact->full_name }} &lt;{{ $contact->email }}&gt;</div>
    @if($templates->where('channel', 'email')->isNotEmpty())
        <select aria-label="Insert email template" data-mail-template>
            <option value="">Insert email template...</option>
            @foreach($templates->where('channel', 'email') as $tpl)
                <option value="{{ $tpl->template_id }}" data-subject="{{ $renderedAll[$tpl->template_id]['subject'] ?? '' }}"
                        data-body="{{ $renderedAll[$tpl->template_id]['body'] ?? '' }}" data-topic="{{ $tpl->category }}">{{ $tpl->name }}</option>
            @endforeach
        </select>
    @endif
    <label for="email-subject">Subject</label>
    <input id="email-subject" name="subject" required maxlength="200" value="{{ $mine('email', 'subject') }}">
    <label for="email-message">Message</label>
    <textarea id="email-message" name="message" rows="7" required maxlength="4500">{{ $mine('email', 'message') }}</textarea>
    @if(old('_modal') === 'email')
        @error('subject')<div class="error">{{ $message }}</div>@enderror
        @error('message')<div class="error">{{ $message }}</div>@enderror
    @endif
    @include('contacts._reach-about', ['marker' => 'email'])
</x-modal>

<script>
(function () {
    if (window.crcReach) { return; }   // once: the page may be swapped in again and again
    window.crcReach = true;
    // Capture phase, so the form is emptied before partial.js opens the email pop-up. The tel: link still dials.
    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-call-log], a[data-modal="email-modal"]') : null;
        if (!a) { return; }
        var dialog = document.getElementById(a.getAttribute('data-call-log') || 'email-modal');
        if (!dialog || typeof dialog.showModal !== 'function' || dialog.open) { return; }
        dialog.querySelector('form').reset();
        dialog.querySelectorAll('.error').forEach(function (el) { el.remove(); });
        if (a.hasAttribute('data-call-log')) { setTimeout(function () { dialog.showModal(); }, 0); }
    }, true);
    document.addEventListener('change', function (e) {
        if (!e.target.matches || !e.target.matches('[data-mail-template]')) { return; }
        var opt = e.target.options[e.target.selectedIndex], form = e.target.form;
        if (!opt.value) { return; }
        form.elements['subject'].value = opt.dataset.subject || '';
        form.elements['message'].value = opt.dataset.body || '';
        if (opt.dataset.topic) { form.elements['topic'].value = opt.dataset.topic; }
    });
})();
</script>
