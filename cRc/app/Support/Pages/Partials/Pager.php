<?php

$props['showHasPages'] = (bool) ($paginator->hasPages());
if ($props['showHasPages']) {
    $props['showTotal'] = (bool) ($paginator->total() > 0);
    if ($props['showTotal']) {
        $props['firstItem'] = $paginator->firstItem();
        $props['lastItem'] = $paginator->lastItem();
        $props['total'] = $paginator->total();
    } else {
    }
    $props['showOnFirstPage'] = (bool) ($paginator->onFirstPage());
    if ($props['showOnFirstPage']) {
    } else {
        $props['previousPageUrl'] = $paginator->previousPageUrl();
    }
    $props['currentPage'] = $paginator->currentPage();
    $props['lastPage'] = max(1, $paginator->lastPage());
    $props['showHasMorePages'] = (bool) ($paginator->hasMorePages());
    if ($props['showHasMorePages']) {
        $props['nextPageUrl'] = $paginator->nextPageUrl();
    } else {
    }
}
