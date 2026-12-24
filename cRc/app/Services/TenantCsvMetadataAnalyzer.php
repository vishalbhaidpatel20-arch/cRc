<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Throwable;

class TenantCsvMetadataAnalyzer
{
    private const MAX_ROWS = 500;

    private const MAX_COLUMNS = 100;

    /**
     * Read row contents locally and return only column names and aggregate counts.
     *
     * @return array{row_count: int, columns: list<array{source_index: int, header: string, non_empty: int, empty: int, value_types: array<string, int>}>}
     */
    public function analyze(UploadedFile $file): array
    {
        $stream = fopen($file->getRealPath(), 'rb');

        if ($stream === false) {
            throw new TenantImportReviewException('The CSV could not be opened for local analysis.');
        }

        try {
            do {
                $headers = fgetcsv($stream, null, ',', '"', '');
            } while ($headers !== false && $this->isBlankRow($headers));

            if ($headers === false) {
                throw new TenantImportReviewException('The CSV is empty. Add a header row and try again.');
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            if (! mb_check_encoding(implode('', array_map('strval', $headers)), 'UTF-8')) {
                throw new TenantImportReviewException('The CSV header must use UTF-8 encoding.');
            }
            if (count($headers) > self::MAX_COLUMNS) {
                throw new TenantImportReviewException('The CSV has too many columns; the maximum is '.self::MAX_COLUMNS.'.');
            }

            $columns = [];
            $seen = [];
            foreach ($headers as $index => $header) {
                $identifier = $this->sanitizeHeader((string) $header);
                $canonical = $identifier !== '' ? $identifier : 'source_column_'.($index + 1);
                if (isset($seen[$canonical])) {
                    throw new TenantImportReviewException('The CSV has duplicate column names. Rename the duplicate header and retry.');
                }
                $seen[$canonical] = true;
                $columns[] = [
                    'source_index' => $index,
                    'header' => $canonical,
                    'non_empty' => 0,
                    'empty' => 0,
                    'value_types' => ['boolean' => 0, 'number' => 0, 'email' => 0, 'date' => 0, 'text' => 0],
                ];
            }

            $rowCount = 0;
            while (($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
                if ($this->isBlankRow($values)) {
                    continue;
                }

                $rowCount++;
                if ($rowCount > self::MAX_ROWS) {
                    throw new TenantImportReviewException('The CSV exceeds the maximum of '.self::MAX_ROWS.' data rows.');
                }
                if (count($values) !== count($columns)) {
                    throw new TenantImportReviewException("CSV data row {$rowCount} has a different number of columns than the header.");
                }
                if (! mb_check_encoding(implode('', array_map('strval', $values)), 'UTF-8')) {
                    throw new TenantImportReviewException("CSV data row {$rowCount} is not valid UTF-8.");
                }

                foreach ($values as $index => $value) {
                    $value = trim((string) $value);
                    if ($value === '') {
                        $columns[$index]['empty']++;

                        continue;
                    }

                    $columns[$index]['non_empty']++;
                    $columns[$index]['value_types'][$this->valueType($value)]++;
                }
            }

            return ['row_count' => $rowCount, 'columns' => $columns];
        } catch (TenantImportReviewException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw new TenantImportReviewException('The CSV could not be parsed. Check its encoding and quoting, then retry.');
        } finally {
            fclose($stream);
        }
    }

    private function sanitizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? '';

        return trim(mb_substr($header, 0, 64), '_');
    }

    private function valueType(string $value): string
    {
        $lower = mb_strtolower($value);

        if (in_array($lower, ['true', 'false', 'yes', 'no', '1', '0'], true)) {
            return 'boolean';
        }
        if (is_numeric($value)) {
            return 'number';
        }
        if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
            return 'email';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            return 'date';
        }

        return 'text';
    }

    /**
     * @param  list<mixed>  $values
     */
    private function isBlankRow(array $values): bool
    {
        return $values === [null] || count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0;
    }
}
