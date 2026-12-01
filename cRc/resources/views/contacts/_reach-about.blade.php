{{-- Topic and optional ticket, shared by the call and email pop-ups. Expects $marker. --}}
@php($typed = fn ($key, $default = null) => old('_modal') === $marker ? old($key, $default) : $default)
<label for="{{ $marker }}-topic">Topic</label>
<select id="{{ $marker }}-topic" name="topic">
    @foreach(\App\Models\Interaction::TOPICS as $tp)
        <option value="{{ $tp }}" @selected($typed('topic', 'query') === $tp)>{{ ucfirst(str_replace('_', ' ', $tp)) }}</option>
    @endforeach
</select>
@if($linkableTickets->isNotEmpty())
    <label for="{{ $marker }}-ticket">About ticket (optional)</label>
    <select id="{{ $marker }}-ticket" name="ticket_id">
        <option value="">No ticket</option>
        @foreach($linkableTickets as $t)
            <option value="{{ $t->ticket_id }}" @selected($typed('ticket_id') == $t->ticket_id)>{{ $t->ticket_no }}: {{ $t->title }}</option>
        @endforeach
    </select>
    @if(old('_modal') === $marker)@error('ticket_id')<div class="error">{{ $message }}</div>@enderror @endif
@endif
