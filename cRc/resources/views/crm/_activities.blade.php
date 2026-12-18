{{-- Activities linked to a CRM record (log entries and planned work), newest first. Expects $activities. --}}
<div class="card">
    <h3 style="margin-top:0">Activities</h3>
    <div data-region="activities">
        <x-grid-skeleton :total="$activities->count()" :page-size="6" />
        <table class="list" data-grid data-page-size="6">
            <tr><th>When</th><th>Kind</th><th data-flex="3" data-nosort>What</th><th>Status</th><th>By / for</th></tr>
            @forelse($activities as $a)
                <tr>
                    <td class="nw">{{ \App\Support\UserTime::local($a->occurred_at ?? $a->due_at, \App\Support\UserTime::zone(request()))->format('d M Y, H:i') }}</td>
                    <td><span class="pill">{{ ucfirst($a->kind) }}</span></td>
                    <td><span style="white-space:pre-wrap">{{ $a->title ? $a->title.($a->body ? ': ' : '') : '' }}{{ $a->body }}</span></td>
                    <td><span class="pill act-{{ $a->isOverdue() ? 'overdue' : $a->status }}">{{ $a->isOverdue() ? 'Overdue' : \App\Models\CrmActivity::label($a->status) }}</span>@if($a->outcome) <span class="muted">{{ \App\Models\CrmActivity::label($a->outcome) }}</span>@endif</td>
                    <td>{{ $a->user?->full_name }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No activities yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>
