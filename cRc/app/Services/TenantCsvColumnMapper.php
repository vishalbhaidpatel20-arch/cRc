<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Throwable;

class TenantCsvColumnMapper
{
    private const PREVIEW_ROWS = 5;

    /**
     * @param  array<int|string, mixed>  $mapping
     * @param  array{label: string, module: string, headers: list<string>, required: list<string>, defaults: array<string, string>}  $definition
     * @return array<int, string>
     */
    public function validateMapping(array $mapping, int $sourceColumnCount, array $definition, bool $requireRequired = true): array
    {
        if (count($mapping) !== $sourceColumnCount) {
            throw new TenantImportReviewException('Map every source column before previewing or confirming this import.');
        }

        $validated = [];
        $usedTargets = [];
        for ($sourceIndex = 0; $sourceIndex < $sourceColumnCount; $sourceIndex++) {
            if (! array_key_exists($sourceIndex, $mapping)) {
                throw new TenantImportReviewException('The source-column mapping is incomplete. Refresh the preview and try again.');
            }

            $target = $mapping[$sourceIndex];
            if (! is_string($target) || ($target !== 'ignore' && ! in_array($target, $definition['headers'], true))) {
                throw new TenantImportReviewException('A source column maps to a field not supported by the selected import type.');
            }
            if ($target !== 'ignore' && isset($usedTargets[$target])) {
                throw new TenantImportReviewException("Only one source column can map to {$target}. Choose a different field or ignore the duplicate source column.");
            }

            $validated[$sourceIndex] = $target;
            if ($target !== 'ignore') {
                $usedTargets[$target] = true;
            }
        }

        if ($requireRequired) {
            $missing = array_values(array_diff($definition['required'], array_keys($usedTargets)));
            if ($missing !== []) {
                throw new TenantImportReviewException('Map source columns to all required fields before continuing: '.implode(', ', $missing).'.');
            }
        }

        return $validated;
    }

    /**
     * @param  array<int, string>  $mapping
     * @param  array{label: string, module: string, headers: list<string>, required: list<string>, defaults: array<string, string>}  $definition
     * @return list<string>
     */
    public function missingRequired(array $mapping, array $definition): array
    {
        return array_values(array_diff($definition['required'], array_values(array_filter($mapping, fn (string $target) => $target !== 'ignore'))));
    }

    /**
     * @param  array<int, string>  $mapping
     * @param  array{label: string, module: string, headers: list<string>, required: list<string>, defaults: array<string, string>}  $definition
     * @return list<array{row_number: int, values: array<string, ?string>}>
     */
    public function preview(UploadedFile $file, array $mapping, array $definition): array
    {
        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw new TenantImportReviewException('The private review upload could not be opened. Analyze the CSV again.');
        }

        try {
            do {
                $sourceHeaders = fgetcsv($stream, null, ',', '"', '');
            } while ($sourceHeaders !== false && $this->isBlankRow($sourceHeaders));
            if ($sourceHeaders === false || count($sourceHeaders) !== count($mapping)) {
                throw new TenantImportReviewException('The private review upload no longer matches its saved mapping. Analyze the CSV again.');
            }

            $preview = [];
            $rowNumber = 1;
            while (($sourceValues = fgetcsv($stream, null, ',', '"', '')) !== false && count($preview) < self::PREVIEW_ROWS) {
                $rowNumber++;
                if ($this->isBlankRow($sourceValues)) {
                    continue;
                }
                if (count($sourceValues) !== count($mapping)) {
                    throw new TenantImportReviewException("Data row {$rowNumber} has a different number of columns than the header.");
                }

                $preview[] = [
                    'row_number' => $rowNumber,
                    'values' => $this->mapValues($sourceValues, $mapping, $definition['headers']),
                ];
            }

            return $preview;
        } catch (TenantImportReviewException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new TenantImportReviewException('The private review upload could not be previewed. Analyze the CSV again.');
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param  list<mixed>  $sourceValues
     * @param  array<int, string>  $mapping
     * @param  list<string>  $targetHeaders
     * @return array<string, ?string>
     */
    public function mapValues(array $sourceValues, array $mapping, array $targetHeaders): array
    {
        $values = array_fill_keys($targetHeaders, null);
        foreach ($mapping as $sourceIndex => $target) {
            if ($target === 'ignore') {
                continue;
            }

            $value = trim((string) ($sourceValues[$sourceIndex] ?? ''));
            if (in_array($target, ['is_active', 'is_primary'], true)) {
                $value = match (mb_strtolower($value)) {
                    'true', 'yes', '1' => '1',
                    'false', 'no', '0' => '0',
                    default => $value,
                };
            }
            $values[$target] = $value === '' ? null : $value;
        }

        return $values;
    }

    /**
     * @param  list<mixed>  $values
     */
    private function isBlankRow(array $values): bool
    {
        return $values === [null] || count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0;
    }
}
