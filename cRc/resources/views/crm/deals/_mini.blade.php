{{-- A short deal grid for account and contact pages. Expects $deals. --}}
<div data-region="deals">
    <x-grid-skeleton :total="$deals->count()" :page-size="6" />
    <table class="list" data-grid data-page-size="6">
        <tr><th>Deal</th><th>Stage</th><th>Amount</th><th>Expected close</th></tr>
        @forelse($deals as $d)
            <tr>
                <td><a href="{{ route('crm.deals.show', $d) }}">{{ $d->name }}</a></td>
                <td><span class="pill deal-{{ $d->stage }}">{{ \App\Models\CrmDeal::stageLabel($d->stage) }}</span></td>
                <td>{{ number_format((float) $d->amount, 2) }}</td>
                <td>{{ $d->expected_close?->format('d M Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">No deals yet.</td></tr>
        @endforelse
    </table>
</div>
