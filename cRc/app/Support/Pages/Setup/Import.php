<?php

$props['title'] = 'Import CSV';
$props['showSelectedEntity'] = (bool) ($selectedEntity);
if ($props['showSelectedEntity']) {
    $props['label'] = $selectedEntity['label'];
    $props['headers'] = implode(', ', $selectedEntity['headers']);
    $props['showHeaderHint'] = (bool) (session('import_result.header_hint'));
    if ($props['showHeaderHint']) {
        $props['header_hint'] = session('import_result.header_hint');
    }
    $props['showImportCancelled'] = (bool) (session('import_cancelled'));
    if ($props['showImportCancelled']) {
        $props['import_cancelled'] = session('import_cancelled');
    }
}
$props['showImportResult'] = (bool) (session('import_result'));
if ($props['showImportResult']) {
    $result = session('import_result');
    $props['entity'] = $result['entity'];
    $props['imported'] = $result['imported'];
    $props['skipped'] = $result['skipped'];
    $props['errors'] = $result['errors'];
    $props['total'] = $result['total'];
    $props['showSkippedRows'] = (bool) ($result['skipped_rows']);
    if ($props['showSkippedRows']) {
        $props['skipped_rowsRows'] = [];
        foreach ($result['skipped_rows'] as $message) {
            $item1 = [];
            $item1['message'] = $message;
            $props['skipped_rowsRows'][] = $item1;
        }
    }
    $props['showRowErrors'] = (bool) ($result['row_errors']);
    if ($props['showRowErrors']) {
        $props['row_errorsRows'] = [];
        foreach ($result['row_errors'] as $message) {
            $item1 = [];
            $item1['message2'] = $message;
            $props['row_errorsRows'][] = $item1;
        }
    }
}
$otherErrors = collect($errors->messages())->except(['entity', 'file', 'review'])->flatten()->unique();
$props['showIsNotEmpty'] = (bool) ($otherErrors->isNotEmpty());
if ($props['showIsNotEmpty']) {
    $props['otherErrorsRows'] = [];
    foreach ($otherErrors as $message) {
        $item1 = [];
        $item1['message3'] = $message;
        $props['otherErrorsRows'][] = $item1;
    }
}
$props['showReview'] = (bool) ($reviewMappingError && ! $review);
if ($props['showReview']) {
    $props['reviewMappingError'] = $reviewMappingError;
}
$props['showReview2'] = (bool) ($review);
if ($props['showReview2']) {
    $props['label2'] = $review['label'];
    $props['row_count'] = $review['row_count'];
    $props['columnsRows'] = [];
    foreach ($review['columns'] as $column) {
        $item1 = [];
        $item1['header'] = $column['header'];
        $item1['source_index'] = $column['source_index'] + 1;
        $item1['non_empty'] = $column['non_empty'];
        $item1['empty'] = $column['empty'];
        $item1['count'] = collect($column['value_types'])->filter(fn ($count) => $count > 0)->map(fn ($count, $type) => "{$type}: {$count}")->implode(', ') ?: '—';
        $props['columnsRows'][] = $item1;
    }
    $props['setupImportPreviewUrl'] = route('setup.import.preview');
    $props['csrf_token'] = csrf_token();
    $props['token'] = $review['token'];
    $props['selectedType'] = $selectedEntityKey;
    $props['reviewTypes'] = [];
    foreach ($entities as $key => $definition) {
        $props['reviewTypes'][$key] = [
            'label' => $definition['label'],
            'headers' => $definition['headers'],
            'required' => $definition['required'],
        ];
    }
    $props['mapping'] = [];
    foreach ($review['columns'] as $column) {
        $index = $column['source_index'];
        $target = old('mapping.'.$index, $review['mapping'][$index] ?? 'ignore');
        $props['mapping'][$index] = in_array($target, $selectedEntity['headers'], true) ? $target : 'ignore';
    }
    $props['setupImportCancelUrl'] = route('setup.import.cancel');
    $props['csrf_token2'] = csrf_token();
    $props['token2'] = $review['token'];
    $props['showMappingNeedsRefresh'] = (bool) ($mappingNeedsRefresh);
    $props['showReviewMappingError'] = (bool) ($reviewMappingError);
    if ($props['showReviewMappingError']) {
        $props['reviewMappingError2'] = $reviewMappingError;
    }
    $props['showMissingRequired'] = (bool) ($missingRequired);
    if ($props['showMissingRequired']) {
        $props['missingRequired'] = implode(', ', $missingRequired);
    }
    $props['previewRows'] = $mappingNeedsRefresh ? [] : $previewRows;
    $props['canConfirm'] = $canConfirm && ! $mappingNeedsRefresh;
    if ($props['canConfirm']) {
        $props['setupImportConfirmUrl'] = route('setup.import.confirm');
        $props['csrf_token3'] = csrf_token();
        $props['token3'] = $review['token'];
        $props['entity_key'] = $review['entity_key'];
    }
}
$props['errorReview'] = (bool) ($errors->has('review'));
if ($props['errorReview']) {
    $message = $errors->first('review');
    $props['message'] = $message;
}
$props['setupImportAnalyzeUrl'] = route('setup.import.analyze');
$props['csrf_token4'] = csrf_token();
$props['entity2'] = $errors->has('entity') ? 'true' : null;
$props['entitiesRows2'] = [];
foreach ($entities as $key => $definition) {
    $item1 = [];
    $item1['key2'] = $key;
    $item1['selected3'] = (bool) ($selectedEntityKey === $key);
    $item1['label2'] = $definition['label'];
    $props['entitiesRows2'][] = $item1;
}
$props['errorEntity'] = (bool) ($errors->has('entity'));
if ($props['errorEntity']) {
    $message = $errors->first('entity');
    $props['message2'] = $message;
}
$props['file'] = $errors->has('file') ? 'true' : null;
$props['errorFile'] = (bool) ($errors->has('file'));
if ($props['errorFile']) {
    $message = $errors->first('file');
    $props['message3'] = $message;
}
$props['entitiesRows3'] = [];
foreach ($entities as $key => $definition) {
    $item1 = [];
    $item1['label3'] = $definition['label'];
    $item1['required2'] = implode(', ', $definition['required']);
    $item1['headers2'] = implode(', ', $definition['headers']);
    $item1['defaultsRows'] = [];
    foreach ($definition['defaults'] as $field => $default) {
        $item2 = [];
        $item2['field'] = $field;
        $item2['default'] = $default;
        $item2['showField'] = (bool) ($field !== array_key_last($definition['defaults']));
        $item1['defaultsRows'][] = $item2;
    }
    $item1['setupImportTemplateUrl'] = route('setup.import.template', $key);
    $props['entitiesRows3'][] = $item1;
}
