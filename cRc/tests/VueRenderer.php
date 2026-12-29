<?php

namespace Tests;

use RuntimeException;

final class VueRenderer
{
    public static function partial(string $name, array $model): string
    {
        return self::render(['partial' => $name, 'model' => $model]);
    }

    public static function render(array $page): string
    {
        static $process, $pipes;
        if (! $process) {
            $process = proc_open(['node', 'tests/Browser/render.mjs'], [
                ['pipe', 'r'], ['pipe', 'w'], STDERR,
            ], $pipes, base_path());
            if (! is_resource($process)) {
                throw new RuntimeException('Cannot start the Vue test renderer.');
            }
        }

        fwrite($pipes[0], json_encode($page, JSON_THROW_ON_ERROR)."\n");
        $line = fgets($pipes[1]);
        if ($line === false) {
            throw new RuntimeException('Vue test renderer stopped.');
        }
        $result = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

        return $result['html'] ?? throw new RuntimeException($result['error']);
    }
}
