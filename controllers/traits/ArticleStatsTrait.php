<?php

/**
 * @file plugins/generic/publicStats/controllers/traits/ArticleStatsTrait.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Trait providing article statistics HTTP endpoints.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\controllers\traits;

use PKP\core\PKPRequest;
use APP\facades\Repo;
use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;

trait ArticleStatsTrait
{
    public function topDownloaded(array $args, PKPRequest $request): void
    {
        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'general-downloads',
            fn(int $contextId) => $this->articleService->getTopDownloadedArticles($request, $contextId, 20, $range['start'], $range['end']),
            "top_downloaded_{$range['start']}_{$range['end']}"
        );
    }

    public function topViewed(array $args, PKPRequest $request): void
    {
        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'general-views',
            fn(int $contextId) => $this->articleService->getTopViewedArticles($request, $contextId, 20, $range['start'], $range['end']),
            "top_viewed_{$range['start']}_{$range['end']}"
        );
    }

    public function recentDownloaded(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'recent-downloads',
            fn(int $contextId) => $this->articleService->getRecentTopDownloadedArticles($request, $contextId, 20),
            'recent_downloaded',
            PublicStatsConstants::CACHE_TTL_INTERNAL / 2
        );
    }

    public function recentViewed(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'recent-views',
            fn(int $contextId) => $this->articleService->getRecentTopViewedArticles($request, $contextId, 20),
            'recent_viewed',
            PublicStatsConstants::CACHE_TTL_INTERNAL / 2
        );
    }

    public function issues(array $args, PKPRequest $request): void
    {
        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'general-issues',
            fn(int $contextId) => $this->issueService->getIssueStats($request, $contextId, $range['start'], $range['end']),
            "issues_{$range['start']}_{$range['end']}"
        );
    }

    public function sections(array $args, PKPRequest $request): void
    {
        $range = $this->getDateRanges(InputValidator::validateYear($request->getUserVar('year')));
        $this->respond(
            $request,
            'general-sections',
            fn(int $contextId) => $this->sectionService->getSectionStats($contextId, $range['start'], $range['end']),
            "sections_{$range['start']}_{$range['end']}"
        );
    }

    public function sectionsList(array $args, PKPRequest $request): void
    {
        $this->respond(
            $request,
            'general-sections',
            function (int $contextId) {
                $result = [];
                $sections = Repo::section()->getCollector()->filterByContextIds([$contextId])->getMany();
                foreach ($sections as $section) {
                    $result[] = ['id' => $section->getId(), 'title' => $section->getLocalizedTitle()];
                }
                return $result;
            },
            'sections_list',
            PublicStatsConstants::CACHE_TTL_INTERNAL * 24
        );
    }
}
