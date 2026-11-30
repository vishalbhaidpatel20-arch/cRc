@extends('layouts.app')
@section('title', $agent->full_name)
@php($initials = collect(preg_split('/\s+/', trim($agent->full_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
@php($zone = \App\Support\UserTime::zone(request()))

@push('assets')
@include('partials.grid-assets')
<style>
    .ag-tiles{display:flex;flex-wrap:wrap;gap:.6rem;margin-bottom:.7rem}
    .ag-tile{display:flex;align-items:baseline;gap:.5rem;min-width:120px;background:#fff;border:1px solid #e8eaf0;border-left:4px solid var(--c);border-radius:10px;padding:.45rem .85rem;box-shadow:0 1px 2px #1f1a5c0f;text-decoration:none}
    .ag-tile b{font-size:1.2rem;line-height:1.4;color:#1f2933}
    .ag-tile span{font-size:.76rem;color:#7b8794;text-transform:uppercase;letter-spacing:.04em}
    .ag-sec{margin-top:1.2rem}
    .ag-sec-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}
    .ag-sec-head h3{margin:0;font-size:1.05rem;color:#1f2933}
</style>
@endpush

@section('content')
@include('partials.flash')
<div class="card">
    <div class="contact-grid">
        <aside data-region="agent-side">
            <div class="prof-hero">
                <div class="prof-banner"></div>
                <div class="avatar xl">{{ $initials }}</div>
                <div class="prof-name">{{ $agent->full_name }}</div>
                <div class="muted">{{ $agent->designation ?: 'Support agent' }}</div>
                <div class="hist-tags" style="justify-content:center">
                    <span class="pill query">Agent</span>
                    <span class="pill {{ $agent->is_active ? 'green' : 'late' }}">{{ $agent->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <div class="prof-quick">
                    @if($agent->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $agent->phone) }}">Call</a>@endif
                    <a href="mailto:{{ $agent->email }}">Email</a>
                    @if($agent->whatsapp_no)<a href="https://wa.me/{{ preg_replace('/\D/', '', $agent->whatsapp_no) }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                </div>
            </div>

            <div class="prof-body">
                <dl class="kv">
                    <dt>Department</dt><dd>{{ $agent->department ?: '-' }}</dd>
                    <dt>Phone</dt><dd>{{ $agent->phone ?: '-' }}</dd>
                    <dt>WhatsApp</dt><dd>{{ $agent->whatsapp_no ? ($agent->whatsapp_no === $agent->phone ? 'Same as phone' : $agent->whatsapp_no) : '-' }}</dd>
                    <dt>Email</dt><dd>{{ $agent->email }}</dd>
                    <dt>Companies</dt><dd>{{ $agent->all_companies ? 'All companies' : $agent->companies->count().' selected' }}</dd>
                    <dt>Joined</dt><dd>{{ \App\Support\UserTime::local($agent->created_at, $zone)->format('j M Y') }}</dd>
                    <dt>Added by</dt><dd>{{ $creator?->full_name ?? '-' }}</dd>
                    <dt>Last log</dt><dd>{{ $conversations->first()?->interaction_at ? \App\Support\UserTime::local($conversations->first()->interaction_at, $zone)->format('j M Y, H:i') : 'Never' }}</dd>
                </dl>

                @unless($agent->all_companies)
                    <div class="prof-label">Works with</div>
                    <div class="hist-tags" style="margin:0 0 1rem">
                        @forelse($agent->companies as $c)<a class="pill teal" href="{{ route('companies.show', $c) }}">{{ $c->name }}</a>
                        @empty<span class="muted" style="font-size:.9rem">No companies selected</span>@endforelse
                    </div>
                @endunless

                <a class="btn block" href="{{ route('admin.progress') }}">Team progress</a>
                <a class="btn outline block" style="margin-top:.5rem" href="{{ route('tickets.index', ['assigned' => $agent->user_id]) }}">All their tickets</a>
                <a class="btn outline block" style="margin-top:.5rem" href="{{ route('admin.users.index') }}">&larr; Back to users</a>
            </div>
        </aside>

        <section>
            <div class="ag-tiles" data-region="agent-stats">
                <div class="ag-tile" style="--c:#5B4BDB"><b>{{ $stats['open'] }}</b><span>Open now</span></div>
                <div class="ag-tile" style="--c:{{ $stats['overdue'] > 0 ? '#d94b4b' : '#2fb37a' }}"><b>{{ $stats['overdue'] }}</b><span>Overdue</span></div>
                <div class="ag-tile" style="--c:#2fb37a"><b>{{ $stats['resolved_week'] }}</b><span>Resolved, 7 days</span></div>
                <div class="ag-tile" style="--c:#2b9fd8"><b>{{ $stats['resolved_total'] }}</b><span>Resolved, all time</span></div>
            </div>

            <div data-region="agent-tickets">
                <div class="ag-sec-head">
                    <h3>Tickets <span class="muted" style="font-weight:normal">({{ $tickets->count() }})</span></h3>
                    <span class="muted" style="font-size:.82rem">Unresolved first, then by priority</span>
                </div>
                <x-grid-skeleton :total="$tickets->count()" :page-size="5" />
                <table class="list" data-grid data-page-size="5">
                    <tr><th>No</th><th data-flex="2.6">Title</th><th data-flex="1.6">Company</th><th>Priority</th><th data-flex="1.2">Status</th><th data-flex="1.4">Due</th></tr>
                    @forelse($tickets as $t)
                        <tr>
                            <td style="white-space:nowrap"><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a> @include('partials.pin-button', ['type' => 'ticket', 'id' => $t->ticket_id])</td>
                            <td>{{ $t->title }}</td>
                            <td>{{ $t->company->name }}<div class="muted" style="font-size:.8rem">{{ $t->contact->full_name }}</div></td>
                            <td><span class="tag {{ $t->priority }}">{{ $t->priority }}</span></td>
                            <td><span class="pill st-{{ $t->status }}">{{ \App\Models\Ticket::statusLabel($t->status) }}</span></td>
                            <td>@if($t->due_at)<span style="white-space:nowrap" class="{{ $t->isOverdue() ? 'overdue' : 'muted' }}">{{ $t->due_at->format('j M Y') }}</span>@else<span class="muted">-</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No tickets assigned to {{ $agent->full_name }}.</td></tr>
                    @endforelse
                </table>
            </div>

            <div data-region="agent-conversations">
                <div class="hist-head" id="conversations">
                    <h3>Recent conversations</h3>
                    <a href="{{ route('interactions.index', ['user_id' => $agent->user_id]) }}" style="font-size:.85rem">View all</a>
                </div>
                @include('partials.conversation-list', ['interactions' => $conversations, 'showContact' => true, 'showTicket' => true])
            </div>
        </section>
    </div>
</div>
@endsection
