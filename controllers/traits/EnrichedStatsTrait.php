<?php

/**
 * @file plugins/generic/publicStats/controllers/traits/EnrichedStatsTrait.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Trait providing OpenAlex-enriched statistics HTTP endpoints.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\controllers\traits;

use PKP\core\PKPRequest;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\jobs\ComputeOpenAlexAggregateJob;

trait EnrichedStatsTrait
{
    private function computedAt(PKPRequest $request, string $type): int
    {
        return (int) ($this->openalexService->getResult($type, (int) $request->getContext()?->getId())['computed_at'] ?? 0);
    }

    public function topCited(array $args, PKPRequest $request): void
    {
        $limit = InputValidator::validateLimit($request->getUserVar('limit'), 20, 100);
        $year = InputValidator::validateYear($request->getUserVar('year'));
        $this->respond(
            $request,
            'top-cited',
            fn(int $contextId) => $this->enrichedService->getTopCitedArticles($request, $contextId, $limit, $year)
        );
    }

    public function citationEvolution(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'citation-evolution',
            fn(int $contextId) => $this->enrichedService->getCitationEvolution($contextId)
        );
    }

    public function openAccessStats(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'open-access-stats',
            fn(int $contextId) => $this->enrichedService->getOpenAccessStats($contextId)
        );
    }

    public function thematicProfile(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'thematic-profile',
            fn(int $contextId) => $this->enrichedService->getThematicProfile($contextId)
        );
    }

    public function citationsByCountry(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'citations-map',
            fn(int $contextId) => $this->enrichedService->getCitationsByCountry($contextId),
            'citations_by_country_' . $this->computedAt($request, ComputeOpenAlexAggregateJob::TYPE_CITATIONS_BY_COUNTRY),
            PublicStatsConstants::CACHE_TTL_INTERNAL,
            fn($data) => is_array($data) && empty($data['is_computing'])
        );
    }

    public function citingJournals(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'citing-journals',
            fn(int $contextId) => $this->enrichedService->getCitingJournals($request, $contextId),
            'citing_journals_' . $this->computedAt($request, ComputeOpenAlexAggregateJob::TYPE_CITING_JOURNALS),
            PublicStatsConstants::CACHE_TTL_INTERNAL,
            fn($data) => $data !== null && empty($data['is_computing'])
        );
    }
}
