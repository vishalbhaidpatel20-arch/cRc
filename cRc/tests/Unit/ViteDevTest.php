<?php

use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

test('Vite starts with a stale hot file and a second launch keeps the original server', function () {
    $project = Storage::fake('vite');
    $project->put('public/hot', 'http://127.0.0.1:1');
    $project->put('package.json', '{"type":"module"}');
    $project->put('app.js', 'export default true;');
    $project->put('vite.config.js', <<<'JS'
        import laravel from 'laravel-vite-plugin';
        export default {
            server: { host: '127.0.0.1', port: 0 },
            plugins: [laravel('app.js')],
        };
        JS);
    $launch = fn () => new Process(['node', base_path('vite-dev.mjs')], $project->path(''), ['CI' => false], null, 15);
    $server = $launch();
    $server->start();

    try {
        $ready = $server->waitUntil(fn (string $type, string $output) => str_contains($output, 'APP_URL'));
        expect($ready)->toBeTrue($server->getErrorOutput());
        $url = $project->get('public/hot');
        expect($url)->toStartWith('http://127.0.0.1:')->not->toBe('http://127.0.0.1:1');

        $duplicate = $launch()->mustRun();

        expect($duplicate->getOutput())->toContain('already running', $url);
        expect($server->isRunning())->toBeTrue();
        expect($project->get('public/hot'))->toBe($url);
    } finally {
        $server->stop();
    }
});
