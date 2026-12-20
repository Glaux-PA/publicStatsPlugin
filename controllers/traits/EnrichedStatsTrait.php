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
use APP\facades\Repo;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\classes\Logger;

trait EnrichedStatsTrait
{
    public function totalEnriched(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            array_keys(PublicStatsConstants::SUBSECTIONS['impact']),
            fn(int $contextId) => $this->enrichedService->getEnrichedContextStats($contextId),
            'total_enriched',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 12,
            fn($data) => empty($data['external']['is_computing'])
        );
    }

    public function externalCitations(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            array_keys(PublicStatsConstants::SUBSECTIONS['impact']),
            fn(int $contextId) => $this->enrichedService->getExternalEnrichmentStats($contextId),
            'external_citations',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 24,
            fn($data) => empty($data['is_computing'])
        );
    }

    public function articleCitationTimeline(array $args, PKPRequest $request): void
    {
        $context = $request->getContext();
        if (!$context) {
            $this->outputError('Context not found', 404);
            return;
        }
        if (!$this->requireSubsection('top-cited', $context)) return;

        if (!$this->withinRateLimit($request, 'timeline', PublicStatsConstants::TIMELINE_RATE_LIMIT)) {
            return;
        }

        $submissionId = InputValidator::validateSubmissionId($request, $request->getUserVar('submissionId'));
        if (!$submissionId) {
            $this->outputError('Invalid or unauthorized submission ID', 400);
            return;
        }

        try {
            $publication = Repo::submission()->get($submissionId)?->getCurrentPublication();
            if (!$publication) {
                $this->outputError('Publication not found', 404);
                return;
            }

            $doi = $publication->getDoi();
            if (!$doi) {
                $this->outputJson(['timeline' => [], 'message' => 'No DOI found']);
                return;
            }

            $metrics = $this->openalexService->getWorkMetrics($doi);
            if (!$metrics) {
                $this->outputJson(['timeline' => [], 'message' => 'Not found in OpenAlex']);
                return;
            }

            $this->outputJson([
                'timeline' => $metrics['counts_by_year'],
                'total_citations' => $metrics['cited_by_count'],
                'fwci' => $metrics['fwci']
            ]);
        } catch (\Throwable $e) {
            Logger::error('Error in articleCitationTimeline', $e);
            $this->outputError('Error loading statistics', 500);
        }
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
            'citations_by_country',
            PublicStatsConstants::CACHE_TTL_EXTERNAL,
            fn($data) => is_array($data) && empty($data['is_computing'])
        );
    }

    public function citingJournals(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'citing-journals',
            fn(int $contextId) => $this->enrichedService->getCitingJournals($request, $contextId),
            'citing_journals',
            PublicStatsConstants::CACHE_TTL_EXTERNAL,
            fn($data) => $data !== null && empty($data['is_computing'])
        );
    }

    public function citingInstitutions(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'citing-journals',
            fn(int $contextId) => $this->enrichedService->getCitingInstitutions($request, $contextId),
            'citing_institutions',
            PublicStatsConstants::CACHE_TTL_EXTERNAL,
            fn($data) => $data !== null && empty($data['is_computing'])
        );
    }
}
