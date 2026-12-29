<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Inertia\Inertia;
use Inertia\Response;

final class DeskPage
{
    /** Only controller-selected view names are accepted. */
    public static function render(string $view, array $context = []): Response
    {
        $component = self::component($view);
        $model = self::data($view, $context);
        $layout = request()->user() ? self::data('layouts.app', $context) : null;

        return Inertia::render($component, [
            'model' => $model,
            'shell' => $layout,
            'pageTitle' => $model['pageTitle'] ?? $model['title'] ?? 'cRc',
        ])->withViewData(['context' => $context]);
    }

    private static function component(string $name): string
    {
        return implode('/', array_map(Str::studly(...), explode('.', $name)));
    }

    /** Each presenter exports only its display fields. Controller data stays server-side. */
    public static function data(string $view, array $input): array
    {
        $file = __DIR__.'/Pages/'.self::component($view).'.php';
        $props = [];
        $errors = session('errors') ?? new ViewErrorBag;
        extract($input, EXTR_SKIP);
        require $file;

        return $props;
    }
}
