<?php

/**
 * @file plugins/generic/publicStats/jobs/ComputeOpenAlexAggregateJob.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ComputeOpenAlexAggregateJob
 * @ingroup plugins_generic_publicStats
 *
 * @brief Background job for OpenAlex aggregates. Single-shot for citing
 *        journals/institutions, chunked for everything else under CHUNKED_TYPES.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\jobs;

use APP\core\Application;
use APP\plugins\generic\publicStats\services\EnrichedStatsService;
use APP\plugins\generic\publicStats\services\OpenAlexService;
use Illuminate\Support\Facades\Cache;
use PKP\jobs\BaseJob;
use PKP\plugins\PluginRegistry;

class ComputeOpenAlexAggregateJob extends BaseJob
{
    public const TYPE_ENRICH_CONTEXT = 'enrich_context';
    public const TYPE_CITING_JOURNALS = 'citing_journals';
    public const TYPE_CITING_INSTITUTIONS = 'citing_institutions';
    public const TYPE_OPEN_ACCESS_STATS = 'open_access_stats';
    public const TYPE_THEMATIC_PROFILE = 'thematic_profile';
    public const TYPE_CITATION_EVOLUTION = 'citation_evolution';
    public const TYPE_TOP_CITED = 'top_cited';
    public const TYPE_CITATIONS_BY_COUNTRY = 'citations_by_country';

    public int $timeout = 600;

    /** @var int BaseJob declares $tries untyped. */
    public $tries = 2;

    private const CHUNKED_TYPES = [
        self::TYPE_ENRICH_CONTEXT,
        self::TYPE_OPEN_ACCESS_STATS,
        self::TYPE_THEMATIC_PROFILE,
        self::TYPE_CITATION_EVOLUTION,
        self::TYPE_TOP_CITED,
        self::TYPE_CITATIONS_BY_COUNTRY,
    ];

    protected int $contextId;
    protected string $type;

    public function __construct(int $contextId, string $type)
    {
        parent::__construct();

        $this->contextId = $contextId;
        $this->type = $type;
    }

    public function handle(): void
    {
        // Rebind so EnrichedStatsService shares this instance. No HTTP context here.
        $openAlexService = new OpenAlexService($this->resolveContactEmail(), $this->resolveApiKey());
        app()->instance(OpenAlexService::class, $openAlexService);
        $enrichedService = app(EnrichedStatsService::class);

        $keepLock = false;
        try {
            if (in_array($this->type, self::CHUNKED_TYPES, true)) {
                $keepLock = $this->handleChunked($openAlexService, $enrichedService);
                return;
            }

            $data = match ($this->type) {
                self::TYPE_CITING_JOURNALS     => $openAlexService->getCitingJournalsSync($this->contextId),
                self::TYPE_CITING_INSTITUTIONS => $openAlexService->getCitingInstitutionsSync($this->contextId),
                default => throw new \InvalidArgumentException("Unknown aggregate type: {$this->type}"),
            };

            Cache::put(
                OpenAlexService::cacheKeyFor($this->type, $this->contextId),
                $data,
                OpenAlexService::aggregateCacheTtl()
            );

            $openAlexService->putResult($this->type, $this->contextId, $data);
        } finally {
            if (!$keepLock) {
                Cache::forget(OpenAlexService::lockKeyFor($this->type, $this->contextId));
            }
        }
    }

    private function handleChunked(
        OpenAlexService $openAlexService,
        EnrichedStatsService $enrichedService
    ): bool {
        $state = $openAlexService->getChunkedState($this->type, $this->contextId)
            ?? ['processed' => 0, 'total' => 0, 'accumulator' => null, 'is_complete' => false];

        if (!empty($state['is_complete'])) {
            return false;
        }

        // Refresh the dispatch lock; chains over 5 min can spawn duplicates.
        Cache::put(
            OpenAlexService::lockKeyFor($this->type, $this->contextId),
            1,
            300
        );

        try {
            $newState = match ($this->type) {
                self::TYPE_ENRICH_CONTEXT       => $enrichedService->enrichContextStatisticsChunk($this->contextId, $state),
                self::TYPE_OPEN_ACCESS_STATS    => $enrichedService->getOpenAccessStatsChunk($this->contextId, $state),
                self::TYPE_THEMATIC_PROFILE     => $enrichedService->getThematicProfileChunk($this->contextId, $state),
                self::TYPE_CITATION_EVOLUTION   => $enrichedService->getCitationEvolutionChunk($this->contextId, $state),
                self::TYPE_TOP_CITED            => $enrichedService->getTopCitedArticlesChunk($this->contextId, $state),
                self::TYPE_CITATIONS_BY_COUNTRY => $enrichedService->getCitationsByCountryChunk($this->contextId, $state),
                default => throw new \InvalidArgumentException("Unknown chunked type: {$this->type}"),
            };
        } catch (\Throwable $e) {
            // Persist progress before the retry.
            $openAlexService->putChunkedState($this->type, $this->contextId, $state);
            throw $e;
        }

        $openAlexService->putChunkedState($this->type, $this->contextId, $newState);

        if (empty($newState['is_complete'])) {
            $openAlexService->dispatchNextChunk($this->type, $this->contextId);

            return true;
        }

        if (is_array($newState['accumulator'] ?? null)) {
            $openAlexService->putResult($this->type, $this->contextId, $newState['accumulator']);
        }

        return false;
    }

    private function resolveContactEmail(): ?string
    {
        $plugin = PluginRegistry::getPlugin('generic', 'publicstatsplugin');
        $email = $plugin?->getSetting($this->contextId, 'openAlexEmail') ?: null;

        if (!$email) {
            $context = Application::get()->getContextDAO()->getById($this->contextId);
            $email = $context?->getData('contactEmail') ?: null;
        }

        return $email;
    }

    private function resolveApiKey(): string
    {
        $plugin = PluginRegistry::getPlugin('generic', 'publicstatsplugin');

        return (string) ($plugin?->getSetting($this->contextId, 'openAlexApiKey') ?: '');
    }
}
