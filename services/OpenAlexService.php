<?php

/**
 * @file plugins/generic/publicStats/services/OpenAlexService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class OpenAlexService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Service for OpenAlex API integration.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use APP\core\Application;
use APP\plugins\generic\publicStats\classes\Logger;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\jobs\ComputeOpenAlexAggregateJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenAlexService
{
    private const WORK_NOT_FOUND = '__not_found__';

    private const WORK_BATCH_SIZE = 50;

    private const CITING_BATCH_SIZE = 50;

    private const CITING_BATCH_MAX_PAGES = 25;

    private const PER_PAGE = 200;

    private const API_BASE = 'https://api.openalex.org';

    private const WORK_FIELDS = 'id,cited_by_count,counts_by_year,topics,open_access';

    private const CITING_FIELDS = 'id,publication_year,primary_location,authorships,referenced_works';
    private ?string $contactEmail;
    private ?string $apiKey;
    private ?int $lastStatus = null;

    private int $failures = 0;

    public function __construct(?string $contactEmail = null, ?string $apiKey = null)
    {
        $this->contactEmail = $contactEmail ?? $this->getContactEmail();
        $this->apiKey = ($apiKey ?? $this->getApiKey()) ?: null;
    }

    private function getApiKey(): ?string
    {
        try {
            $context = Application::get()->getRequest()?->getContext();
            if (!$context) {
                return null;
            }

            $plugin = \PKP\plugins\PluginRegistry::getPlugin('generic', 'publicstatsplugin');

            return $plugin?->getSetting($context->getId(), 'openAlexApiKey') ?: null;
        } catch (\Exception $e) {
            Logger::error('OpenAlex: could not resolve API key', $e);
            return null;
        }
    }

    private function getContactEmail(): ?string
    {
        try {
            $request = Application::get()->getRequest();
            $context = $request?->getContext();

            if (!$context) {
                return null;
            }

            $plugin = \PKP\plugins\PluginRegistry::getPlugin('generic', 'publicstatsplugin');

            $email = $plugin?->getSetting($context->getId(), 'openAlexEmail')
                ?: $context->getData('contactEmail');

            return $email ?: null;
        } catch (\Exception $e) {
            Logger::error('OpenAlex: could not resolve contact email', $e);
            return null;
        }
    }

    /**
     * Perform a GET against the OpenAlex API with retries and exponential backoff.
     *
     * Retries on transient failures (network errors, 429, 5xx). Returns the
     * decoded JSON body on success, or null when all attempts fail.
     * Non-final failures are logged as warnings.
     *
     * @param string $url     Full request URL (without query params).
     * @param array  $query   Query parameters to append.
     * @param int    $timeout Per-attempt timeout, in seconds.
     * @param string $context Short tag used in log lines (e.g. "DOI 10.x/y").
     * @return array|null     Decoded JSON body, or null on permanent failure.
     */
    private function httpGetWithRetry(
        string $url,
        array $query = [],
        int $timeout = 10,
        string $context = ''
    ): ?array {
        $this->lastStatus = null;
        if ($this->isUnavailable()) {
            return null;
        }

        $attempts = 3;
        $backoffMs = [250, 1000, 2000]; // exponential-ish: 250ms, 1s, 2s.

        if (!$this->apiKey && $this->contactEmail && !isset($query['mailto'])) {
            $query['mailto'] = $this->contactEmail;
        }

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $request = Http::timeout($timeout);
                if ($this->apiKey) {
                    $request = $request->withToken($this->apiKey);
                }

                $response = $request->get($url, $query);

                $status = $response->status();
                $this->lastStatus = $status;

                if ($response->successful()) {
                    return $response->json();
                }

                // 4xx (other than 429) are permanent, so don't retry.
                $isTransient = $status === 429 || $status >= 500;
                if (!$isTransient) {
                    if (in_array($status, [401, 403], true)) {
                        $this->failures++;
                    }
                    $json = $response->json();
                    $error = is_array($json) && is_string($json['error'] ?? null) ? $json['error'] : '';
                    $hint = in_array($status, [401, 403], true) ? ' (check the OpenAlex API key in the plugin settings)' : '';
                    if ($status !== 404) {
                        Logger::error("OpenAlex {$context}: non-retryable HTTP {$status}" . ($error !== '' ? ": {$error}" : '') . $hint);
                    }
                    return null;
                }

                $retryAfter = $status === 429 ? (int) $response->header('Retry-After') : 0;
                if ($attempt < $attempts && $retryAfter <= 10) {
                    Logger::warning("OpenAlex {$context}: transient HTTP {$status}, retrying (attempt {$attempt}/{$attempts})");
                    usleep($retryAfter > 0 ? $retryAfter * 1000000 : $backoffMs[$attempt - 1] * 1000);
                    continue;
                }

                $this->failures++;
                Logger::error("OpenAlex {$context}: HTTP {$status} after {$attempt} attempts");
                return null;
            } catch (\Throwable $e) {
                if ($attempt < $attempts) {
                    Logger::warning("OpenAlex {$context}: network error, retrying (attempt {$attempt}/{$attempts})", $e);
                    usleep($backoffMs[$attempt - 1] * 1000);
                    continue;
                }

                $this->failures++;
                Logger::error("OpenAlex {$context}: failed after {$attempts} attempts", $e);
                return null;
            }
        }

        return null;
    }

    /**
     * Cache key that holds the computed aggregate for a given type/context.
     */
    public static function cacheKeyFor(string $type, int $contextId): string
    {
        return "openalex_aggregate_{$type}_{$contextId}";
    }

    /**
     * Lock key to prevent duplicate job dispatch.
     */
    public static function lockKeyFor(string $type, int $contextId): string
    {
        return self::cacheKeyFor($type, $contextId) . '_lock';
    }

    /**
     * TTL for computed aggregates. Shared by the job and the service.
     */
    public static function aggregateCacheTtl(): int
    {
        return PublicStatsConstants::CACHE_TTL_EXTERNAL;
    }

    public function isUnavailable(): bool
    {
        return $this->failures >= PublicStatsConstants::MAX_OPENALEX_FAILURES;
    }

    public static function resultKeyFor(string $type, int $contextId): string
    {
        return "openalex_result_{$type}_{$contextId}";
    }

    public function getResult(string $type, int $contextId): ?array
    {
        $result = Cache::get(self::resultKeyFor($type, $contextId));

        return is_array($result) && array_key_exists('data', $result) ? $result : null;
    }

    public function putResult(string $type, int $contextId, mixed $data): void
    {
        Cache::put(
            self::resultKeyFor($type, $contextId),
            ['data' => $data, 'computed_at' => time()],
            PublicStatsConstants::CACHE_TTL_RESULT
        );
    }

    public function isResultStale(array $result): bool
    {
        return (time() - (int) ($result['computed_at'] ?? 0)) > PublicStatsConstants::CACHE_TTL_EXTERNAL;
    }

    public static function cooldownKeyFor(string $type, int $contextId): string
    {
        return self::cacheKeyFor($type, $contextId) . '_cooldown';
    }

    public static function resetAggregates(int $contextId): void
    {
        foreach (ComputeOpenAlexAggregateJob::TYPES as $type) {
            Cache::forget(self::cacheKeyFor($type, $contextId));
            Cache::forget(self::lockKeyFor($type, $contextId));
            Cache::forget(self::cooldownKeyFor($type, $contextId));
            Cache::forget(self::resultKeyFor($type, $contextId));
        }
    }

    public static function markFailed(string $type, int $contextId): void
    {
        Cache::put(self::cooldownKeyFor($type, $contextId), 1, PublicStatsConstants::JOB_FAILURE_COOLDOWN);
        Cache::forget(self::lockKeyFor($type, $contextId));
    }

    public function refreshAggregate(string $type, int $contextId): bool
    {
        $lockKey = self::lockKeyFor($type, $contextId);
        if (Cache::has(self::cooldownKeyFor($type, $contextId)) || !Cache::add($lockKey, 1, PublicStatsConstants::JOB_LOCK_TTL)) {
            return false;
        }

        Cache::forget(self::cacheKeyFor($type, $contextId));
        ComputeOpenAlexAggregateJob::dispatch($contextId, $type)->delay(1);

        return true;
    }

    // Chunked state shape: { processed, total, accumulator, is_complete }.
    public function getChunkedState(string $type, int $contextId): ?array
    {
        return Cache::get(self::cacheKeyFor($type, $contextId));
    }

    public function putChunkedState(string $type, int $contextId, array $state): void
    {
        Cache::put(
            self::cacheKeyFor($type, $contextId),
            $state,
            self::aggregateCacheTtl()
        );
    }

    public function forgetChunkedState(string $type, int $contextId): void
    {
        Cache::forget(self::cacheKeyFor($type, $contextId));
        Cache::forget(self::lockKeyFor($type, $contextId));
    }

    /**
     * Wrapper-side dispatch. Skips if another dispatch is already in flight.
     */
    public function dispatchChunkJob(string $type, int $contextId): bool
    {
        $lockKey = self::lockKeyFor($type, $contextId);
        if (!Cache::has(self::cooldownKeyFor($type, $contextId)) && Cache::add($lockKey, 1, PublicStatsConstants::JOB_LOCK_TTL)) {
            ComputeOpenAlexAggregateJob::dispatch($contextId, $type)->delay(1);
            return true;
        }
        return false;
    }

    /**
     * Re-dispatch from inside a running chunk job. Skips the lock on purpose:
     * the wrapper still holds it and the chain would stop at the first chunk.
     */
    public function dispatchNextChunk(string $type, int $contextId): void
    {
        ComputeOpenAlexAggregateJob::dispatch($contextId, $type)->delay(PublicStatsConstants::JOB_CHUNK_DELAY);
    }

    public static function chunkedPlaceholder(?array $state): array
    {
        return [
            'is_computing' => true,
            'progress' => [
                'processed' => $state['processed'] ?? 0,
                'total'     => $state['total'] ?? null,
            ],
        ];
    }

    /**
     * Sanitize a DOI for safe use in API URLs.
     *
     * Strips control characters (line breaks, null bytes, etc.) that could
     * enable HTTP header injection, then URL-encodes the result for safe
     * concatenation into API request URLs. Returns null if the DOI is empty
     * after sanitization so callers can skip the API call entirely.
     *
     * @param string $doi Raw DOI string
     * @return string|null URL-encoded DOI, or null if the input is empty/invalid
     */
    private function sanitizeDoi(string $doi): ?string
    {
        $doi = trim($doi);
        $doi = preg_replace('/[\r\n\x00-\x1f]/', '', $doi);

        if ($doi === '') {
            return null;
        }

        return urlencode($doi);
    }
    public function getWorkByDOI(string $doi): ?array
    {
        $sanitizedDoi = $this->sanitizeDoi($doi);
        if ($sanitizedDoi === null) {
            return null;
        }

        $cacheKey = $this->workCacheKey($doi);

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached === self::WORK_NOT_FOUND ? null : $cached;
        }

        usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);
        $work = $this->httpGetWithRetry(
            self::API_BASE . '/works/doi:' . $sanitizedDoi,
            ['select' => self::WORK_FIELDS],
            10,
            "DOI {$doi}"
        );

        if ($work !== null) {
            Cache::put($cacheKey, $work, PublicStatsConstants::CACHE_TTL_EXTERNAL);
        } elseif ($this->lastStatus === 404) {
            Cache::put($cacheKey, self::WORK_NOT_FOUND, PublicStatsConstants::CACHE_TTL_INTERNAL);
        }

        return $work;
    }
    
    public function warmWorks(array $dois): void
    {
        $pending = [];
        foreach (array_unique(array_filter($dois)) as $doi) {
            $normalized = strtolower(preg_replace('/[\x00-\x1f]/', '', trim($doi)));
            if ($normalized === '' || strpbrk($normalized, ',|') !== false || Cache::get($this->workCacheKey($doi)) !== null) {
                continue;
            }
            $pending[$normalized][] = $this->workCacheKey($doi);
        }

        foreach (array_chunk($pending, self::WORK_BATCH_SIZE, true) as $chunk) {
            usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);
            $body = $this->httpGetWithRetry(
                self::API_BASE . '/works',
                [
                    'filter' => 'doi:' . implode('|', array_keys($chunk)),
                    'select' => self::WORK_FIELDS . ',doi,locations',
                    'per_page' => self::PER_PAGE,
                ],
                20,
                'batch of ' . count($chunk) . ' DOIs'
            );
            if ($body === null) {
                return;
            }

            $found = [];
            $complete = $this->isLastPage($body, 1);
            foreach ($body['results'] ?? [] as $work) {
                $matches = array_intersect_key($chunk, array_flip($this->workDois($work)));
                $complete = $complete && $matches !== [];
                unset($work['locations']);
                $found += array_fill_keys(array_keys($matches), $work);
            }

            foreach ($chunk as $normalized => $cacheKeys) {
                foreach ($cacheKeys as $cacheKey) {
                    if (isset($found[$normalized])) {
                        Cache::put($cacheKey, $found[$normalized], PublicStatsConstants::CACHE_TTL_EXTERNAL);
                    } elseif ($complete) {
                        Cache::put($cacheKey, self::WORK_NOT_FOUND, PublicStatsConstants::CACHE_TTL_INTERNAL);
                    }
                }
            }
        }
    }

    private function workDois(array $work): array
    {
        $urls = [$work['doi'] ?? ''];
        foreach ($work['locations'] ?? [] as $location) {
            $urls[] = $location['id'] ?? '';
            $urls[] = $location['landing_page_url'] ?? '';
        }

        return array_unique(array_map(
            fn($url) => strtolower(preg_replace('#^(doi:|https?://(dx\.)?doi\.org/)#i', '', (string) $url)),
            $urls
        ));
    }

    private function workCacheKey(string $doi): string
    {
        return 'openalex_work_' . md5($doi);
    }

    public function forgetWorks(array $dois): void
    {
        foreach ($dois as $doi) {
            $work = Cache::get($this->workCacheKey($doi));
            if (is_array($work) && isset($work['id'])) {
                Cache::forget($this->citingCacheKey((string) $work['id']));
            }
            Cache::forget($this->workCacheKey($doi));
        }
    }

    public function getWorkMetrics(string $doi): ?array
    {
        $work = $this->getWorkByDOI($doi);
        if (!$work) {
            return null;
        }
        return [
            'openalex_id' => $work['id'] ?? null,
            'cited_by_count' => $work['cited_by_count'] ?? 0,
            'counts_by_year' => $work['counts_by_year'] ?? [],
            'topics' => $work['topics'] ?? [],
            'oa_status' => $work['open_access']['oa_status'] ?? 'closed',
            'is_oa' => $work['open_access']['is_oa'] ?? false,
        ];
    }
    
    public function warmCitingWorksForDois(array $dois): void
    {
        $ids = [];
        foreach ($dois as $doi) {
            if (!$doi) {
                continue;
            }

            $work = $this->getWorkByDOI($doi);
            if ($work && !empty($work['id'])) {
                $ids[] = $work['id'];
            }
        }

        $this->warmCitingWorks($ids);
    }

    public function warmCitingWorks(array $openalexIds): void
    {
        $pending = [];
        foreach (array_unique($openalexIds) as $id) {
            if (Cache::get($this->citingCacheKey($id)) === null) {
                $pending[] = $id;
            }
        }

        foreach (array_chunk($pending, self::CITING_BATCH_SIZE) as $chunk) {
            $this->fetchCitingWorksBatch($chunk);
        }
    }

    private function fetchCitingWorksBatch(array $openalexIds): void
    {
        $shortIds = [];
        foreach ($openalexIds as $id) {
            $shortIds[] = basename((string) $id);
        }

        $citingByWork = array_fill_keys($openalexIds, []);

        for ($page = 1; $page <= self::CITING_BATCH_MAX_PAGES; $page++) {
            usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);

            $body = $this->httpGetWithRetry(
                self::API_BASE . '/works',
                [
                    'filter' => 'cites:' . implode('|', $shortIds),
                    'select' => self::CITING_FIELDS,
                    'per_page' => self::PER_PAGE,
                    'page' => $page,
                ],
                20,
                'citing batch of ' . count($shortIds) . ' works, page ' . $page
            );

            if ($body === null) {
                return;
            }

            foreach ($body['results'] ?? [] as $citingWork) {
                foreach ($citingWork['referenced_works'] ?? [] as $referenced) {
                    if (isset($citingByWork[$referenced])) {
                        $citingByWork[$referenced][] = $citingWork;
                    }
                }
            }

            if ($this->isLastPage($body, $page)) {
                foreach ($citingByWork as $id => $results) {
                    Cache::put(
                        $this->citingCacheKey((string) $id),
                        $results,
                        PublicStatsConstants::CACHE_TTL_EXTERNAL
                    );
                }

                return;
            }
        }
    }

    private function isLastPage(array $body, int $page): bool
    {
        $count = $body['meta']['count'] ?? null;

        return count($body['results'] ?? []) < self::PER_PAGE
            || (is_numeric($count) && $page * self::PER_PAGE >= (int) $count);
    }

    private function citingCacheKey(string $openalexId): string
    {
        return "openalex_citing_paginated_" . md5($openalexId);
    }
    public function getCitingWorks(string $openalexId): ?array
    {
        $cacheKey = $this->citingCacheKey($openalexId);

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $results   = [];
        $maxPages  = 5; // safety cap: up to 1 000 citing works
        $anyFailed = false;
        $complete  = false;

        for ($page = 1; $page <= $maxPages; $page++) {
            usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);

            $body = $this->httpGetWithRetry(
                self::API_BASE . '/works',
                ['filter' => 'cites:' . $openalexId, 'select' => self::CITING_FIELDS, 'per_page' => self::PER_PAGE, 'page' => $page],
                10,
                "citing {$openalexId} page {$page}"
            );

            if ($body === null) {
                $anyFailed = true;
                break;
            }

            $results = array_merge($results, $body['results'] ?? []);

            if ($this->isLastPage($body, $page)) {
                $complete = true;
                break;
            }
        }

        if ($anyFailed) {
            return null;
        }

        if (!$complete) {
            Logger::warning("OpenAlex citing {$openalexId}: more than " . count($results) . ' citing works, list truncated');
        }

        Cache::put($cacheKey, $results, $complete ? PublicStatsConstants::CACHE_TTL_EXTERNAL : PublicStatsConstants::CACHE_TTL_INTERNAL);

        return $results;
    }
    
}