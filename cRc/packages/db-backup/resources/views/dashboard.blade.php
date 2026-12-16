@php
    // Not Number::fileSize(): it needs the intl extension, which a PC or server may not have.
    $size = function ($bytes) {
        if ($bytes === null) {
            return '-';
        }
        foreach (['B', 'KB', 'MB'] as $unit) {
            if ($bytes < 1024) {
                return round($bytes, 1).' '.$unit;
            }
            $bytes /= 1024;
        }

        return round($bytes, 1).' GB';
    };
    $when = fn ($time) => $time ? $time->copy()->setTimezone($timezone)->format('d M Y, H:i') : '-';
    $total = $counts->sum();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Database backups</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f5fb;color:#1f2933;font-size:15px}
        header{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;padding:.9rem 1rem;background:#1F1A5C;color:#fff}
        header h1{margin:0;font-size:1.15rem}
        header a{color:#cfcbff;text-decoration:none;font-size:.9rem}
        main{max-width:1200px;margin:0 auto;padding:1rem}
        .cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.75rem;margin-bottom:1rem}
        .card{background:#fff;border:1px solid #e6e8f0;border-radius:12px;padding:.75rem .9rem}
        .card span{display:block;color:#69758a;font-size:.8rem}
        .card strong{display:block;font-size:1.25rem;margin-top:.2rem}
        .note{padding:.7rem .9rem;border-radius:10px;margin-bottom:.75rem}
        .warn{background:#fff5d6;border:1px solid #f0d27a}
        .ok{background:#e3f6e8;border:1px solid #a9dcb8}
        .bad{background:#fdeaea;border:1px solid #f2b8b8}
        .bar{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-bottom:.75rem}
        .bar a{padding:.35rem .75rem;border-radius:999px;background:#fff;border:1px solid #dcdfea;text-decoration:none;color:inherit;font-size:.88rem}
        .bar a.on{background:#5B4BDB;border-color:#5B4BDB;color:#fff}
        .bar form{margin-left:auto}
        button,.btn{font:inherit;font-size:.85rem;padding:.35rem .7rem;border-radius:8px;border:1px solid #c9cdf5;background:#fff;color:#1F1A5C;cursor:pointer;text-decoration:none}
        button.primary{background:#5B4BDB;border-color:#5B4BDB;color:#fff;font-size:.92rem;padding:.5rem 1rem}
        button.danger{color:#b42318;border-color:#f2b8b8}
        .table{overflow-x:auto;background:#fff;border:1px solid #e6e8f0;border-radius:12px}
        table{width:100%;border-collapse:collapse;min-width:760px}
        th,td{text-align:left;padding:.6rem .75rem;border-bottom:1px solid #eef0f6;vertical-align:top}
        th{font-size:.78rem;text-transform:uppercase;color:#69758a}
        td.actions{white-space:nowrap}
        td.actions form{display:inline}
        .badge{display:inline-block;padding:.15rem .55rem;border-radius:999px;font-size:.78rem;font-weight:600}
        .pending{background:#eef0f6}.running{background:#e0e9ff;color:#1d4ed8}.success{background:#e3f6e8;color:#1a7f37}.failed{background:#fdeaea;color:#b42318}
        .error{color:#b42318;font-size:.82rem;max-width:22rem;overflow-wrap:anywhere}
        .pages{display:flex;gap:.5rem;margin-top:.75rem}
    </style>
</head>
<body>
<header>
    <h1>Database backups</h1>
    <a href="{{ url('/') }}">&larr; Back to {{ config('app.name') }}</a>
</header>
<main>
    @if(session('db-backup.status'))<div class="note ok" role="status">{{ session('db-backup.status') }}</div>@endif
    @if(session('db-backup.error'))<div class="note bad" role="alert">{{ session('db-backup.error') }}</div>@endif

    {{-- Refreshed every 5 seconds by the script below. --}}
    <div id="live">
        @foreach($warnings as $warning)<div class="note warn">{{ $warning }}</div>@endforeach

        <div class="cards">
            <div class="card"><span>Total</span><strong>{{ $total }}</strong></div>
            @foreach(\VishalPatel\DbBackup\Models\BackupRun::STATUSES as $name)
                <div class="card"><span>{{ $name === 'success' ? 'Successful' : ucfirst($name) }}</span><strong>{{ $counts[$name] ?? 0 }}</strong></div>
            @endforeach
            <div class="card"><span>Last successful</span><strong>{{ $lastSuccess?->finished_at->diffForHumans() ?? 'Never' }}</strong></div>
            <div class="card"><span>Next scheduled</span><strong>{{ $next->format('d M, H:i') }}</strong><span>{{ $timezone }}</span></div>
            <div class="card"><span>Space used</span><strong>{{ $size($spaceBytes) }}</strong></div>
        </div>

        <div class="bar">
            <a href="{{ route('db-backup.index') }}" @class(['on' => ! $status])>All</a>
            @foreach(\VishalPatel\DbBackup\Models\BackupRun::STATUSES as $name)
                <a href="{{ route('db-backup.index', ['status' => $name]) }}" @class(['on' => $status === $name])>{{ $name === 'success' ? 'Successful' : ucfirst($name) }}</a>
            @endforeach
            <form method="post" action="{{ route('db-backup.store') }}">@csrf<button class="primary">Back up now</button></form>
        </div>

        <div class="table">
            <table>
                <thead><tr><th>Status</th><th>File</th><th>Started</th><th>Duration</th><th>Size</th><th>By</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse($runs as $run)
                    <tr>
                        <td><span class="badge {{ $run->status }}">{{ ucfirst($run->status) }}</span></td>
                        <td>{{ $run->file_name ?? '-' }}@if($run->error)<div class="error">{{ $run->error }}</div>@endif</td>
                        <td>{{ $when($run->started_at) }}</td>
                        <td>{{ $run->started_at && $run->finished_at ? (int) $run->started_at->diffInSeconds($run->finished_at).' s' : '-' }}</td>
                        <td>{{ $size($run->size_bytes) }}</td>
                        <td>{{ $run->triggered_by }}</td>
                        <td class="actions">
                            @if($run->status === 'success')
                                <a class="btn" href="{{ route('db-backup.download', $run) }}">Download</a>
                            @elseif($run->status === 'failed')
                                <form method="post" action="{{ route('db-backup.retry', $run) }}">@csrf<button>Retry</button></form>
                            @endif
                            @if($run->status !== 'running')
                                <form method="post" action="{{ route('db-backup.destroy', $run) }}" data-confirm="Delete this backup and its file? This cannot be undone.">@csrf @method('delete')<button class="danger">Delete</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No backups here yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pages">
            @unless($runs->onFirstPage())<a class="btn" href="{{ $runs->previousPageUrl() }}">Previous</a>@endunless
            @if($runs->hasMorePages())<a class="btn" href="{{ $runs->nextPageUrl() }}">Next</a>@endif
        </div>
    </div>
</main>
<script>
    document.addEventListener('submit', function (e) {
        var question = e.target.getAttribute('data-confirm');
        if (question && !window.confirm(question)) { e.preventDefault(); }
    });
    setInterval(function () {
        if (document.hidden) { return; }
        fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok && !r.redirected ? r.text() : null; })
            .then(function (html) {
                var fresh = html && new DOMParser().parseFromString(html, 'text/html').getElementById('live');
                if (fresh) { document.getElementById('live').innerHTML = fresh.innerHTML; }
            })
            .catch(function () {});
    }, 5000);
</script>
</body>
</html>
