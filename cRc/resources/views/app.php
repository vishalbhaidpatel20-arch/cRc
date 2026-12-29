<?php

use Illuminate\Foundation\Vite;
use Inertia\Ssr\SsrState;

$ssr = app(SsrState::class)->setPage($page)->dispatch();
?>
<!DOCTYPE html>
<html lang="en" data-module="<?= e($page['props']['shell']['module'] ?? 'support') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/crc-badge.svg')) ?>">
    <title><?= e($page['props']['pageTitle']) ?> - cRc</title>
    <?php if ($page['component'] === 'Landing') { ?>
        <meta name="description" content="Manage client tickets and conversations in cRc Support Desk. Track leads, schedule follow-ups and manage deals in CRM Desk.">
    <?php } ?>
    <?= app(Vite::class)('resources/js/inertia.js') ?>
    <?= $ssr?->head ?>
</head>
<body>
    <noscript>Enable JavaScript to use cRc.</noscript>
    <div id="desk-recovery" hidden>Unable to load the page. <a href="">Reload</a></div>
    <script>
        window.addEventListener('error', event => {
            if (event.target?.matches?.('script[type="module"][src]')) {
                document.getElementById('desk-recovery').hidden = false;
            }
        }, true);
    </script>
    <?php if ($ssr) { ?>
        <?= $ssr->body ?>
    <?php } else { ?>
        <script data-page="app" type="application/json"><?= json_encode($page, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script><div id="app"></div>
    <?php } ?>
</body>
</html>
