<?php

/**
 * @file plugins/generic/publicStats/services/SectionStatsService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class SectionStatsService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Service for journal section statistics.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use APP\core\Services;
use APP\statistics\StatisticsHelper;
use APP\core\Application;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use APP\plugins\generic\publicStats\services\BaseStatsService;
use APP\plugins\generic\publicStats\helpers\StatsAggregationHelper;

class SectionStatsService extends BaseStatsService
{
    public function getSectionStats(
        int $contextId,
        ?string $dateStart = null,
        ?string $dateEnd = null
    ): array {
        $statsService = Services::get('publicationStats');
        $dateRange = $this->getDateRange($dateStart, $dateEnd);

        $baseParams = [
            'contextIds' => [$contextId],
            'dateStart' => $dateRange['start'],
            'dateEnd' => $dateRange['end']
        ];

        $downloadRecords = $statsService->getTotals(
            array_merge($baseParams, ['assocTypes' => [Application::ASSOC_TYPE_SUBMISSION_FILE]])
        );

        $viewRecords = $statsService->getTotals(
            array_merge($baseParams, ['assocTypes' => [Application::ASSOC_TYPE_SUBMISSION]])
        );

        $sectionBySubmission = DB::table('submissions as s')
            ->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')
            ->where('s.context_id', $contextId)
            ->whereNotNull('p.section_id')
            ->pluck('p.section_id', 's.submission_id')
            ->map(fn($id) => (int) $id)
            ->all();

        $sections = [];
        foreach (Repo::section()->getCollector()->filterByContextIds([$contextId])->getMany() as $section) {
            $sections[$section->getId()] = [
                'sectionId' => $section->getId(),
                'sectionTitle' => $section->getLocalizedTitle(),
            ];
        }

        return StatsAggregationHelper::aggregate($downloadRecords, $viewRecords, $sectionBySubmission, $sections);
    }
}