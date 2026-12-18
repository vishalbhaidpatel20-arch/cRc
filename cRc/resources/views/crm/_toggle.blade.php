{{-- Deactivate / activate button (CRM records are never deleted). Expects $record and $route (the module's "active" route). --}}
@can('toggle', $record)
    <form method="POST" action="{{ route($route, $record) }}" style="display:inline">
        @csrf @method('PATCH')
        <button class="btn light" type="submit">{{ $record->is_active ? 'Deactivate' : 'Activate' }}</button>
    </form>
@endcan
