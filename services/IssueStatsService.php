<?php

/**
 * @file plugins/generic/publicStats/services/IssueStatsService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class IssueStatsService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Service for issue-level statistics.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use APP\core\Services;
use APP\statistics\StatisticsHelper;
use APP\core\Application;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use PKP\core\PKPRequest;
use APP\plugins\generic\publicStats\services\BaseStatsService;
use APP\plugins\generic\publicStats\helpers\StatsAggregationHelper;

class IssueStatsService extends BaseStatsService
{
    public function getIssueStats(
        PKPRequest $request,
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

        $issues = [];
        foreach (Repo::issue()->getCollector()->filterByContextIds([$contextId])->getMany() as $issue) {
            $issues[$issue->getId()] = $issue;
        }

        $issueStats = StatsAggregationHelper::aggregate(
            $downloadRecords,
            $viewRecords,
            $this->getIssueBySubmission($contextId),
            array_map(fn($issue) => ['issueId' => $issue->getId(), 'issueTitle' => $issue->getIssueIdentification()], $issues)
        );

        foreach ($issueStats as &$stats) {
            $stats['urlPublished'] = $request->getDispatcher()->url(
                $request,
                Application::ROUTE_PAGE,
                null,
                'issue',
                'view',
                $issues[$stats['issueId']]->getBestIssueId()
            );
        }
        unset($stats);

        return $issueStats;
    }

    private function getIssueBySubmission(int $contextId): array
    {
        return DB::table('submissions as s')
            ->join('publication_settings as ps', function ($join) {
                $join->on('ps.publication_id', '=', 's.current_publication_id')
                    ->where('ps.setting_name', '=', 'issueId')
                    ->where('ps.locale', '=', '');
            })
            ->where('s.context_id', $contextId)
            ->pluck('ps.setting_value', 's.submission_id')
            ->map(fn($id) => (int) $id)
            ->all();
    }


}