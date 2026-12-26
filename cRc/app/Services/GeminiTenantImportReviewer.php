<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;

class GeminiTenantImportReviewer
{
    /**
     * @param  array{row_count: int, columns: list<array{source_index: int, header: string, non_empty: int, empty: int, value_types: array<string, int>}>}  $metadata
     * @param  array<string, array{label: string, module: string, headers: list<string>, required: list<string>, defaults: array<string, string>}>  $candidates
     * @return array{entity_key: string, mapping: array<int, string>}
     */
    public function review(array $metadata, array $candidates): array
    {
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            throw new TenantImportReviewException('AI review is unavailable because GEMINI_API_KEY is missing. Add your Gemini API key to the project .env file, then run php artisan config:clear and retry. GEMINI_MODEL is optional and defaults to gemini-3.5-flash-lite. No records were imported.');
        }

        if ($candidates === []) {
            throw new TenantImportReviewException('No import types are available for this tenant plan.');
        }

        $candidateList = [];
        foreach ($candidates as $id => $candidate) {
            $candidateList[] = [
                'id' => $id,
                'label' => $candidate['label'],
                'expected_headers' => $candidate['headers'],
            ];
        }
        $allowedIds = array_keys($candidates);
        $allowedColumns = [];
        foreach ($candidates as $candidate) {
            $allowedColumns = array_merge($allowedColumns, $candidate['headers']);
        }
        $allowedColumns = array_values(array_unique($allowedColumns));
        $mappingTargets = array_values(array_unique(array_merge($allowedColumns, ['ignore'])));

        try {
            $model = rawurlencode((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->timeout(25)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => [
                        'parts' => [[
                            'text' => 'Classify the CSV structure using only the supplied sanitized source headers and aggregate column counts. No record values are provided. Choose one permitted entity id and map each source column index to at most one allowed canonical target column for that entity, or "ignore" when there is no safe match. Preserve source column indices exactly; never infer or move values between rows or columns. Do not provide prose or record data.',
                        ]],
                    ],
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [[
                            'text' => json_encode([
                                'metadata' => $metadata,
                                'permitted_candidates' => $candidateList,
                            ], JSON_THROW_ON_ERROR),
                        ]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0,
                        'maxOutputTokens' => 1024,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => [
                            'type' => 'object',
                            'properties' => [
                                'entity_id' => ['type' => 'string', 'enum' => $allowedIds],
                                'column_mappings' => [
                                    'type' => 'array',
                                    'items' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'source_index' => ['type' => 'integer'],
                                            'target_column' => ['type' => 'string', 'enum' => $mappingTargets],
                                        ],
                                        'required' => ['source_index', 'target_column'],
                                        'propertyOrdering' => ['source_index', 'target_column'],
                                    ],
                                ],
                            ],
                            'required' => ['entity_id', 'column_mappings'],
                            'propertyOrdering' => ['entity_id', 'column_mappings'],
                        ],
                    ],
                ]);
        } catch (ConnectionException) {
            throw new TenantImportReviewException('We couldn’t reach Gemini. No records were imported. Select your CSV again and retry in a moment. If this continues, ask your administrator to check the server connection.');
        } catch (JsonException) {
            throw new TenantImportReviewException('AI review could not prepare sanitized CSV metadata. No import was run.');
        }

        if ($response->status() === 429) {
            $retryAfter = filter_var($response->header('Retry-After'), FILTER_VALIDATE_INT);
            $retryMessage = $retryAfter !== false && $retryAfter > 0
                ? " Wait {$retryAfter} seconds before retrying."
                : ' Wait briefly before retrying.';

            throw new TenantImportReviewException('Gemini API rate limit or quota reached. Check your Gemini API quotas and billing, then retry.'.$retryMessage.' No import was run.');
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new TenantImportReviewException('Gemini rejected the API key or project access. Verify GEMINI_API_KEY and that the Gemini API is enabled for its Google AI Studio project. No import was run.');
        }

        if ($response->status() === 404) {
            throw new TenantImportReviewException('The configured Gemini model is unavailable for this API key. Check GEMINI_MODEL and model access; the default is gemini-3.5-flash-lite. No import was run.');
        }

        if (! $response->successful()) {
            throw new TenantImportReviewException('Gemini review failed with HTTP '.$response->status().'. No import was run; retry later or check the Gemini API configuration.');
        }

        $content = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($content) || $content === '' || $response->json('promptFeedback.blockReason')) {
            throw new TenantImportReviewException('Gemini did not return a usable review. No import was run; retry the analysis.');
        }

        try {
            $review = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new TenantImportReviewException('Gemini returned an invalid review. No import was run; retry the analysis.');
        }

        if (! is_array($review)) {
            throw new TenantImportReviewException('Gemini returned an invalid review. No import was run; retry the analysis.');
        }

        $entityId = $review['entity_id'] ?? null;
        $mappings = $review['column_mappings'] ?? null;
        if (! is_string($entityId) || ! in_array($entityId, $allowedIds, true)) {
            throw new TenantImportReviewException('Gemini returned a review outside the permitted format. No import was run; retry the analysis.');
        }
        if (! is_array($mappings) || count($mappings) !== count($metadata['columns'])) {
            $mappingCount = is_array($mappings) ? count($mappings) : 0;
            throw new TenantImportReviewException("Gemini returned {$mappingCount} source-column mappings for ".count($metadata['columns']).' CSV columns. No import was run; retry the analysis.');
        }

        $candidateHeaders = $candidates[$entityId]['headers'];
        $mapping = [];
        foreach ($mappings as $item) {
            if (! is_array($item)) {
                throw new TenantImportReviewException('Gemini returned an invalid source-to-target mapping. No import was run; retry the analysis.');
            }
            $sourceIndex = $item['source_index'] ?? null;
            $targetColumn = $item['target_column'] ?? null;
            if (! is_int($sourceIndex) || $sourceIndex < 0 || $sourceIndex >= count($metadata['columns'])
                || ! is_string($targetColumn) || ($targetColumn !== 'ignore' && ! in_array($targetColumn, $candidateHeaders, true))
                || array_key_exists($sourceIndex, $mapping)) {
                throw new TenantImportReviewException('Gemini returned an invalid source-to-target mapping. No import was run; retry the analysis.');
            }
            $mapping[$sourceIndex] = $targetColumn;
        }
        if (count($mapping) !== count($metadata['columns'])) {
            throw new TenantImportReviewException('Gemini did not map every source column. No import was run; retry the analysis.');
        }

        return [
            'entity_key' => $entityId,
            'mapping' => $mapping,
        ];
    }
}
