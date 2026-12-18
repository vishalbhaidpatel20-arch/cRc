{{-- A record's details as a two-column grid. Expects $rows: [label => html-safe value (an HtmlString or plain text)]. --}}
<div data-region="details">
    <x-grid-skeleton :total="count($rows)" :page-size="count($rows)" />
    <table class="list" data-grid data-page-size="{{ count($rows) }}">
        <tr><th data-nosort>Detail</th><th data-nosort data-flex="4">Value</th></tr>
        @foreach($rows as $label => $value)
            <tr><td>{{ $label }}</td><td>{{ $value === null || $value === '' ? '—' : $value }}</td></tr>
        @endforeach
    </table>
</div>
