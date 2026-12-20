<?php

/**
 * @file plugins/generic/publicStats/controllers/traits/AuthorReviewerStatsTrait.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Trait providing author and reviewer statistics HTTP endpoints.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\controllers\traits;

use PKP\core\PKPRequest;
use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;

trait AuthorReviewerStatsTrait
{
    public function authorsByCountry(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'authors-by-country',
            fn(int $contextId) => $this->authorReviewerService->getAuthorsByCountry($contextId),
            'authors_by_country',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 2
        );
    }

    public function authorsByInstitution(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'authors-by-institution',
            fn(int $contextId) => $this->authorReviewerService->getAuthorsByInstitution($contextId),
            'authors_by_institution',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 2
        );
    }

    public function reviewersByCountry(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'reviewers-by-country',
            fn(int $contextId) => $this->authorReviewerService->getReviewersByCountry($contextId),
            'reviewers_by_country',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 2
        );
    }

    public function reviewersByInstitution(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'reviewers-by-institution',
            fn(int $contextId) => $this->authorReviewerService->getReviewersByInstitution($contextId),
            'reviewers_by_institution',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 2
        );
    }

    public function reviewerList(array $args, PKPRequest $request): void
    {
        $year = InputValidator::validateYear($request->getUserVar('year'));
        $this->respond(
            $request,
            'reviewer-list',
            fn(int $contextId) => $this->authorReviewerService->getReviewerList($contextId, $year !== null ? (int) $year : null),
            'reviewer_list_' . ($year ?? 'all'),
            PublicStatsConstants::CACHE_TTL_INTERNAL * 2
        );
    }

    public function authorStats(array $args, PKPRequest $request): void
    {
        $authorKey = InputValidator::validateAuthorKey($request->getUserVar('authorKey'));
        if (!$authorKey) {
            $this->outputError('Invalid author key', 400);
            return;
        }

        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'author-individual-stats',
            fn(int $contextId) => $this->authorStatsService->getAuthorStats($request, $contextId, $authorKey, $range['start'], $range['end']),
            'author_stats_' . InputValidator::sanitizeForCacheKey($authorKey) . "_{$range['start']}_{$range['end']}",
            PublicStatsConstants::CACHE_TTL_INTERNAL,
            fn($data) => ($data['author'] ?? null) !== null
        );
    }

    public function authorsListForStats(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'author-individual-stats',
            fn(int $contextId) => $this->authorStatsService->getAuthorsForContext($contextId, 1),
            'authors_list_stats',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 24
        );
    }
}
