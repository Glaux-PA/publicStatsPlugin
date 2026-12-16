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
use APP\facades\Repo;
use APP\plugins\generic\publicStats\classes\Logger;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\jobs\ComputeOpenAlexAggregateJob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PKP\submission\PKPSubmission;

class OpenAlexService
{
    private const WORK_NOT_FOUND = '__not_found__';

    private const MAX_CITING_FAILURES = 10;

    private const CITING_BATCH_SIZE = 50;

    private const CITING_BATCH_MAX_PAGES = 25;

    private const PER_PAGE = 200;

    private const API_BASE = 'https://api.openalex.org';
    private ?string $contactEmail;
    private ?string $apiKey;
    private ?int $lastStatus = null;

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
                    $json = $response->json();
                    $error = is_array($json) && is_string($json['error'] ?? null) ? $json['error'] : '';
                    $hint = in_array($status, [401, 403], true) ? ' (check the OpenAlex API key in the plugin settings)' : '';
                    Logger::error("OpenAlex {$context}: non-retryable HTTP {$status}" . ($error !== '' ? ": {$error}" : '') . $hint);
                    return null;
                }

                if ($attempt < $attempts) {
                    Logger::warning("OpenAlex {$context}: transient HTTP {$status}, retrying (attempt {$attempt}/{$attempts})");
                    usleep($backoffMs[$attempt - 1] * 1000);
                    continue;
                }

                Logger::error("OpenAlex {$context}: HTTP {$status} after {$attempts} attempts");
                return null;
            } catch (\Throwable $e) {
                if ($attempt < $attempts) {
                    Logger::warning("OpenAlex {$context}: network error, retrying (attempt {$attempt}/{$attempts})", $e);
                    usleep($backoffMs[$attempt - 1] * 1000);
                    continue;
                }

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

    public function refreshAggregate(string $type, int $contextId): bool
    {
        $lockKey = self::lockKeyFor($type, $contextId);
        if (!Cache::add($lockKey, 1, 300)) {
            return false;
        }

        Cache::forget(self::cacheKeyFor($type, $contextId));
        ComputeOpenAlexAggregateJob::dispatch($contextId, $type);

        return true;
    }

    /**
     * Return cached aggregate data if present; otherwise enqueue the
     * background job (locked to prevent duplicate dispatch) and return the
     * placeholder. The worker fills the cache; later requests get real data.
     */
    public function cachedOrEnqueue(string $type, int $contextId, mixed $placeholder): mixed
    {
        $cacheKey = self::cacheKeyFor($type, $contextId);
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $result = $this->getResult($type, $contextId);
        if ($result !== null) {
            if ($this->isResultStale($result)) {
                $this->refreshAggregate($type, $contextId);
            }

            return $result['data'];
        }

        // Cache::add is atomic, so concurrent callers skip dispatch.
        $lockKey = self::lockKeyFor($type, $contextId);
        $lockTtl = max(120, (int) (PublicStatsConstants::CACHE_TTL_EXTERNAL / 24));
        if (Cache::add($lockKey, 1, $lockTtl)) {
            ComputeOpenAlexAggregateJob::dispatch($contextId, $type);
        }

        return $placeholder;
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
        if (Cache::add($lockKey, 1, 300)) {
            ComputeOpenAlexAggregateJob::dispatch($contextId, $type);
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
        ComputeOpenAlexAggregateJob::dispatch($contextId, $type);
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

        $cacheKey = "openalex_work_" . md5($doi);

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached === self::WORK_NOT_FOUND ? null : $cached;
        }

        usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);
        $work = $this->httpGetWithRetry(
            self::API_BASE . '/works/doi:' . $sanitizedDoi,
            [],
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
    
    public function getWorkMetrics(string $doi): ?array
    {
        $work = $this->getWorkByDOI($doi);
        if (!$work) {
            return null;
                }
        return [
            'openalex_id' => $work['id'] ?? null,
            'cited_by_count' => $work['cited_by_count'] ?? 0,
            'fwci' => $work['fwci'] ?? null,
            'counts_by_year' => $work['counts_by_year'] ?? [],
            'topics' => $work['topics'] ?? [],
            'primary_topic' => $work['primary_topic'] ?? null,
            'sustainable_development_goals' => $work['sustainable_development_goals'] ?? [],
            'grants' => $work['grants'] ?? [],
            'oa_status' => $work['open_access']['oa_status'] ?? 'closed',
            'is_oa' => $work['open_access']['is_oa'] ?? false,
            'countries_distinct_count' => $work['countries_distinct_count'] ?? 0,
            'institutions_distinct_count' => $work['institutions_distinct_count'] ?? 0,
            'is_retracted' => $work['is_retracted'] ?? false,
            'referenced_works_count' => count($work['referenced_works'] ?? []),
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

        for ($page = 1; $page <= $maxPages; $page++) {
            usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);

            $body = $this->httpGetWithRetry(
                self::API_BASE . '/works',
                ['filter' => 'cites:' . $openalexId, 'per_page' => self::PER_PAGE, 'page' => $page],
                10,
                "citing {$openalexId} page {$page}"
            );

            if ($body === null) {
                $anyFailed = true;
                break;
            }

            $results = array_merge($results, $body['results'] ?? []);

            if ($this->isLastPage($body, $page)) break;
        }

        if ($anyFailed) {
            return null;
        }

        Cache::put($cacheKey, $results, PublicStatsConstants::CACHE_TTL_EXTERNAL);

        return $results;
    }
    


    /**
     * Citing journals. Returns the cached payload, or null while a queue job
     * is computing it (the caller turns that null into an `is_computing` placeholder).
     */
    public function getCitingJournals(int $contextId): ?array
    {
        return $this->cachedOrEnqueue(
            ComputeOpenAlexAggregateJob::TYPE_CITING_JOURNALS,
            $contextId,
            null
        );
    }

    /**
     * Synchronous computation of citing journals. Called from the queue job.
     */
    public function getCitingJournalsSync(int $contextId): array
    {
        $submissions = Repo::submission()
            ->getCollector()
            ->filterByContextIds([$contextId])
            ->filterByStatus([PKPSubmission::STATUS_PUBLISHED])
            ->getMany();

        $journalCitations = [];

        $userGroups = Repo::userGroup()->getCollector()
            ->filterByContextIds([$contextId])
            ->getMany();

        $failed = 0;

        $this->warmCitingWorksForDois(array_map(
            fn($submission) => $submission->getCurrentPublication()?->getDoi(),
            iterator_to_array($submissions)
        ));
        foreach ($submissions as $submission) {
                $publication = $submission->getCurrentPublication();
                if (!$publication) continue;

                $doi = $publication->getDoi();
                if (!$doi) continue;

                $work = $this->getWorkByDOI($doi);
                if (!$work || empty($work['id'])) continue;
                
                $openalexId = $work['id'];
                $citingWorks = $this->getCitingWorks($openalexId);
                if ($citingWorks === null) {
                    $failed++;
                    if ($failed > self::MAX_CITING_FAILURES) {
                        throw new \RuntimeException('OpenAlex unavailable: ' . $failed . ' failed citing lookups');
                    }

                    continue;
                }
                
                $datePublished = $publication->getData('datePublished');
                $articleInfo = [
                    'id' => $submission->getId(),
                    'bestId' => $publication->getData('urlPath') ?: $submission->getId(),
                    'title' => $publication->getLocalizedTitle(),
                    'authors' => $publication->getAuthorString($userGroups),
                    'year' => $datePublished ? date('Y', strtotime($datePublished)) : null,
                    'doi' => $doi
                ];

               foreach ($citingWorks as $citingWork) {
                    $primaryLocation = $citingWork['primary_location'] ?? null;
                    
                    if (!$primaryLocation || !is_array($primaryLocation)) {
                        continue;
                    }
                    
                    $source = $primaryLocation['source'] ?? null;
                    
                    if (!$source || 
                        !is_array($source) ||
                        empty($source['id']) || 
                        !isset($source['display_name']) ||
                        trim((string)$source['display_name']) === '') {
                        continue;
                    }
                    
                    $citationYear = $citingWork['publication_year'] ?? null;

                    $sourceId = $source['id'];
                    $sourceName = trim((string)$source['display_name']); 
                    
                    if (!isset($journalCitations[$sourceId])) {
                        $journalCitations[$sourceId] = [
                            'id' => $sourceId,
                            'name' => $sourceName,
                            'issn' => $source['issn_l'] ?? null,
                            'type' => $source['type'] ?? 'unknown',
                            'host_organization' => $source['host_organization_name'] ?? null,
                            'citations' => 0,
                            'citations_by_year' => [],
                            'cited_articles' => []
                        ];
                    }
                    
                    $journalCitations[$sourceId]['citations']++;
                    
                    if ($citationYear) {
                        if (!isset($journalCitations[$sourceId]['citations_by_year'][$citationYear])) {
                            $journalCitations[$sourceId]['citations_by_year'][$citationYear] = 0;
                        }
                        $journalCitations[$sourceId]['citations_by_year'][$citationYear]++;
                    }
                    
                    $articleId = $articleInfo['id'];
                    $articleYearKey = $articleId . '_' . $citationYear;

                    if (!isset($journalCitations[$sourceId]['cited_articles'][$articleYearKey])) {
                        $journalCitations[$sourceId]['cited_articles'][$articleYearKey] = [
                            'id' => $articleId,
                            'bestId' => $articleInfo['bestId'],
                            'title' => $articleInfo['title'],
                            'authors' => $articleInfo['authors'],
                            'year' => $articleInfo['year'],
                            'doi' => $articleInfo['doi'],
                            'citation_year' => $citationYear,
                            'times_cited' => 0
                        ];
                    }
                    $journalCitations[$sourceId]['cited_articles'][$articleYearKey]['times_cited']++;
                }
                
                usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);
            }
            
            foreach ($journalCitations as &$journal) {
                $journal['cited_articles'] = array_values($journal['cited_articles']);
                usort($journal['cited_articles'], fn($a, $b) => $b['times_cited'] - $a['times_cited']);
            }
            unset($journal); // drop the foreach reference before the next usort.

        usort($journalCitations, fn($a, $b) => $b['citations'] - $a['citations']);

        return array_values($journalCitations);
    }

    /**
     * Citing institutions. Returns the cached payload, or null while a queue job
     * is computing it (the caller turns that null into an `is_computing` placeholder).
     */
    public function getCitingInstitutions(int $contextId): ?array
    {
        return $this->cachedOrEnqueue(
            ComputeOpenAlexAggregateJob::TYPE_CITING_INSTITUTIONS,
            $contextId,
            null
        );
    }

    /**
     * Synchronous computation of citing institutions. Called from the queue job.
     */
    public function getCitingInstitutionsSync(int $contextId): array
    {
        $submissions = Repo::submission()
            ->getCollector()
            ->filterByContextIds([$contextId])
            ->filterByStatus([PKPSubmission::STATUS_PUBLISHED])
            ->getMany();

        $institutionCitations = [];

        $userGroups = Repo::userGroup()->getCollector()
            ->filterByContextIds([$contextId])
            ->getMany();

        $failed = 0;

        $this->warmCitingWorksForDois(array_map(
            fn($submission) => $submission->getCurrentPublication()?->getDoi(),
            iterator_to_array($submissions)
        ));
        foreach ($submissions as $submission) {
                $publication = $submission->getCurrentPublication();
                if (!$publication) continue;

                $doi = $publication->getDoi();
                if (!$doi) continue;

                $work = $this->getWorkByDOI($doi);
                if (!$work || empty($work['id'])) continue;
                
                $openalexId = $work['id'];
                $citingWorks = $this->getCitingWorks($openalexId);
                if ($citingWorks === null) {
                    $failed++;
                    if ($failed > self::MAX_CITING_FAILURES) {
                        throw new \RuntimeException('OpenAlex unavailable: ' . $failed . ' failed citing lookups');
                    }

                    continue;
                }
                
                $datePublished = $publication->getData('datePublished');
                $articleInfo = [
                    'id' => $submission->getId(),
                    'bestId' => $publication->getData('urlPath') ?: $submission->getId(),
                    'title' => $publication->getLocalizedTitle(),
                    'authors' => $publication->getAuthorString($userGroups),
                    'year' => $datePublished ? date('Y', strtotime($datePublished)) : null,
                    'doi' => $doi
                ];
                
                foreach ($citingWorks as $citingWork) {
                    if (empty($citingWork['authorships'])) continue;
                    
                    $citationYear = $citingWork['publication_year'] ?? null;

                    $seenInstitutions = [];
                    
                    foreach ($citingWork['authorships'] as $authorship) {
                        if (empty($authorship['institutions'])) continue;
                        
                        foreach ($authorship['institutions'] as $institution) {
                            $institutionId = $institution['id'] ?? null;
                            $institutionName = $institution['display_name'] ?? null;
                            
                            if (!$institutionId || !$institutionName) continue;
                            
                            if (isset($seenInstitutions[$institutionId])) continue;
                            $seenInstitutions[$institutionId] = true;
                            
                            if (!isset($institutionCitations[$institutionId])) {
                                $institutionCitations[$institutionId] = [
                                    'id' => $institutionId,
                                    'name' => $institutionName,
                                    'country_code' => $institution['country_code'] ?? null,
                                    'type' => $institution['type'] ?? 'unknown',
                                    'ror' => $institution['ror'] ?? null,
                                    'citations' => 0,
                                    'citations_by_year' => [],
                                    'cited_articles' => []
                                ];
                            }
                            
                            $institutionCitations[$institutionId]['citations']++;
                            
                            if ($citationYear) {
                                if (!isset($institutionCitations[$institutionId]['citations_by_year'][$citationYear])) {
                                    $institutionCitations[$institutionId]['citations_by_year'][$citationYear] = 0;
                                }
                                $institutionCitations[$institutionId]['citations_by_year'][$citationYear]++;
                            }
                            
                            $articleId = $articleInfo['id'];
                            $articleYearKey = $articleId . '_' . $citationYear;
                            
                            if (!isset($institutionCitations[$institutionId]['cited_articles'][$articleYearKey])) {
                                $institutionCitations[$institutionId]['cited_articles'][$articleYearKey] = [
                                    'id' => $articleId,
                                    'bestId' => $articleInfo['bestId'],
                                    'title' => $articleInfo['title'],
                                    'authors' => $articleInfo['authors'],
                                    'year' => $articleInfo['year'],
                                    'doi' => $articleInfo['doi'],
                                    'citation_year' => $citationYear,
                                    'times_cited' => 0
                                ];
                            }
                            $institutionCitations[$institutionId]['cited_articles'][$articleYearKey]['times_cited']++;
                        }
                    }
                }
                
                usleep(PublicStatsConstants::OPENALEX_RATE_LIMIT_DELAY);
            }
            
            foreach ($institutionCitations as &$institution) {
                $institution['cited_articles'] = array_values($institution['cited_articles']);
                usort($institution['cited_articles'], fn($a, $b) => $b['times_cited'] - $a['times_cited']);
            }
            unset($institution); // drop the foreach reference before the next usort.

        usort($institutionCitations, fn($a, $b) => $b['citations'] - $a['citations']);

        return array_values($institutionCitations);
    }
}