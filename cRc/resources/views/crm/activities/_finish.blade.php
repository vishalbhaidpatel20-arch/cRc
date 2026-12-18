{{-- "Done" / "Cancel" pop-up for one open item. Expects $item. --}}
<x-modal :id="'finish-'.$item->crm_activity_id" :marker="($item->kind === 'call' ? 'call' : 'event').'-finish-'.$item->crm_activity_id" :title="'Finish '.$item->kind" :action="route('crm.activities.finish', $item)" submit="Save"
         note="Once done or cancelled it is final.">
    <label>Result *</label>
    <select name="status" required>
        <option value="done">Done</option>
        <option value="cancelled">Cancelled</option>
    </select>
    @if($item->kind === 'call')
        <label>Call outcome</label>
        <select name="outcome">
            <option value="">—</option>
            @foreach(\App\Models\CrmActivity::OUTCOMES as $o)<option value="{{ $o }}">{{ \App\Models\CrmActivity::label($o) }}</option>@endforeach
        </select>
    @endif
    <label>Notes</label>
    <textarea name="notes" rows="3" maxlength="2000"></textarea>
    <input type="hidden" name="return_to" value="{{ url()->full() }}">
</x-modal>
