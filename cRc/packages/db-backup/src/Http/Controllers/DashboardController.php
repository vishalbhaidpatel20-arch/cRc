<?php

namespace VishalPatel\DbBackup\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use VishalPatel\DbBackup\BackupRunner;
use VishalPatel\DbBackup\Jobs\RunBackup;
use VishalPatel\DbBackup\Models\BackupRun;

/**
 * The backup dashboard. Access is decided by the route middleware (viewDbBackup). Actions take a history row id;
 * a file path never comes from the browser. There is deliberately no restore.
 */
class DashboardController
{
    public function index(Request $request): View
    {
        BackupRun::failStale();

        $status = in_array($request->query('status'), BackupRun::STATUSES, true) ? $request->query('status') : null;
        $counts = BackupRun::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $lastSuccess = BackupRun::where('status', 'success')->latest('finished_at')->first();
        $timezone = config('db-backup.schedule.timezone');

        $next = CarbonImmutable::now($timezone)->setTimeFromTimeString(config('db-backup.schedule.daily_at'));

        $warnings = [];
        if (! $lastSuccess || $lastSuccess->finished_at->lt(now()->subDay())) {
            $warnings[] = 'No successful backup in the last 24 hours.';
        }
        if (BackupRun::where('status', 'pending')->where('created_at', '<', now()->subMinutes(2))->exists()) {
            $warnings[] = 'A backup has been waiting for over 2 minutes. Is the backup queue worker running?';
        }

        return view('db-backup::dashboard', [
            'runs' => BackupRun::when($status, fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'lastSuccess' => $lastSuccess,
            'spaceBytes' => $this->spaceUsed(),
            'next' => $next->isPast() ? $next->addDay() : $next,
            'timezone' => $timezone,
            'warnings' => $warnings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->queue($request);
    }

    public function retry(Request $request, BackupRun $run): RedirectResponse
    {
        abort_unless($run->status === 'failed', 409);

        return $this->queue($request);
    }

    public function download(BackupRun $run): BinaryFileResponse
    {
        $path = $this->pathOf($run);
        abort_unless($run->status === 'success' && $path && is_file($path), 404);

        return response()->download($path);
    }

    public function destroy(BackupRun $run): RedirectResponse
    {
        if ($run->status === 'running') {
            return back()->with('db-backup.error', 'A running backup cannot be deleted.');
        }

        if ($path = $this->pathOf($run)) {
            File::delete($path);
        }
        $run->delete();

        return back()->with('db-backup.status', 'Backup deleted.');
    }

    /** One backup at a time: nothing new while another is waiting or running. */
    private function queue(Request $request): RedirectResponse
    {
        // The lock stops two clicks at the same moment from both passing the check.
        $queued = Cache::lock('db-backup:queueing', 10)->get(function () use ($request) {
            BackupRun::failStale();

            if (BackupRun::whereIn('status', ['pending', 'running'])->exists()) {
                return false;
            }

            $user = $request->user();
            $run = BackupRun::create(['triggered_by' => $user?->full_name ?? $user?->name ?? 'dashboard']);
            RunBackup::dispatch($run->id);

            return true;
        });

        return redirect()->route('db-backup.index')->with(
            $queued ? 'db-backup.status' : 'db-backup.error',
            $queued ? 'Backup queued.' : 'A backup is already waiting or running.',
        );
    }

    /** The file of a run, or null unless its name is one this package writes. */
    private function pathOf(BackupRun $run): ?string
    {
        return $run->file_name && preg_match(BackupRunner::filePattern(), $run->file_name)
            ? rtrim(config('db-backup.path'), '\\/').DIRECTORY_SEPARATOR.$run->file_name
            : null;
    }

    /** Size of all backup files on disk, including ones made before there was a history. */
    private function spaceUsed(): int
    {
        $dir = config('db-backup.path');

        return File::isDirectory($dir)
            ? collect(File::files($dir))
                ->filter(fn ($f) => preg_match(BackupRunner::filePattern(), $f->getFilename()))
                ->sum(fn ($f) => $f->getSize())
            : 0;
    }
}
