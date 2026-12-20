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
 * @brief Background job that computes OpenAlex aggregates in chunks.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\jobs;

use APP\core\Application;
use APP\plugins\generic\publicStats\services\EnrichedStatsService;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\services\OpenAlexService;
use Illuminate\Support\Facades\Cache;
use PKP\jobs\BaseJob;
use PKP\plugins\PluginRegistry;

class ComputeOpenAlexAggregateJob extends BaseJob
{
    public const TYPE_CITING_JOURNALS = 'citing_journals_chunked';
    public const TYPE_OPEN_ACCESS_STATS = 'open_access_stats';
    public const TYPE_THEMATIC_PROFILE = 'thematic_profile';
    public const TYPE_CITATION_EVOLUTION = 'citation_evolution';
    public const TYPE_TOP_CITED = 'top_cited';
    public const TYPE_CITATIONS_BY_COUNTRY = 'citations_by_country';

    public const TYPES = [
        self::TYPE_CITING_JOURNALS,
        self::TYPE_OPEN_ACCESS_STATS,
        self::TYPE_THEMATIC_PROFILE,
        self::TYPE_CITATION_EVOLUTION,
        self::TYPE_TOP_CITED,
        self::TYPE_CITATIONS_BY_COUNTRY,
    ];

    public int $timeout = 600;

    /** @var int BaseJob declares $tries untyped. */
    public $tries = 2;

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

        if (!$this->handleChunked($openAlexService, $enrichedService)) {
            Cache::forget(OpenAlexService::lockKeyFor($this->type, $this->contextId));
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
            PublicStatsConstants::JOB_LOCK_TTL
        );

        try {
            $newState = match ($this->type) {
                self::TYPE_OPEN_ACCESS_STATS    => $enrichedService->getOpenAccessStatsChunk($this->contextId, $state),
                self::TYPE_THEMATIC_PROFILE     => $enrichedService->getThematicProfileChunk($this->contextId, $state),
                self::TYPE_CITATION_EVOLUTION   => $enrichedService->getCitationEvolutionChunk($this->contextId, $state),
                self::TYPE_TOP_CITED            => $enrichedService->getTopCitedArticlesChunk($this->contextId, $state),
                self::TYPE_CITATIONS_BY_COUNTRY => $enrichedService->getCitationsByCountryChunk($this->contextId, $state),
                self::TYPE_CITING_JOURNALS      => $enrichedService->getCitingJournalsChunk($this->contextId, $state),
                default => throw new \InvalidArgumentException("Unknown chunked type: {$this->type}"),
            };
            if ($openAlexService->isUnavailable()) {
                throw new \RuntimeException('OpenAlex unavailable, the chunk will be retried');
            }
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

    public function failed(\Throwable $e): void
    {
        OpenAlexService::markFailed($this->type, $this->contextId);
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
