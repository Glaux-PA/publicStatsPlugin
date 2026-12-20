<?php

/**
 * @file plugins/generic/publicStats/services/EditorialStatsService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class EditorialStatsService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Service for editorial workflow statistics.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use Illuminate\Support\Facades\DB;
use PKP\submission\PKPSubmission;
use PKP\decision\Decision;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\services\BaseStatsService;

class EditorialStatsService extends BaseStatsService
{
    private const ACCEPT_DECISIONS = [
        Decision::ACCEPT,
        Decision::SKIP_EXTERNAL_REVIEW,
        Decision::SEND_TO_PRODUCTION,
    ];

    private const DECLINE_DECISIONS = [
        Decision::INITIAL_DECLINE,
        Decision::DECLINE,
    ];

    public function getStats(
        int $contextId,
        ?string $dateStart = null,
        ?string $dateEnd = null
    ): ?array {
        $dateRange = $this->getDateRange($dateStart, $dateEnd);
        $startTime = strtotime($dateRange['start']);
        $endTime = strtotime($dateRange['end']);

        $monthlyStats = $this->aggregate(
            $contextId,
            $this->initializeMonthlyStats($startTime, $endTime),
            'Y-m',
            date('Y-m-d', $startTime),
            date('Y-m-d', $endTime)
        );

        return array_values($monthlyStats);
    }

    public function getAnnualStats(int $contextId): array
    {
        $startYear = PublicStatsConstants::MIN_YEAR;
        $endYear = (int)date('Y');

        $annualStats = $this->aggregate(
            $contextId,
            $this->initializeAnnualStats($startYear, $endYear),
            'Y',
            "{$startYear}-01-01",
            "{$endYear}-12-31"
        );

        return array_values($annualStats);
    }

    private function initializeMonthlyStats(int $startTime, int $endTime): array
    {
        $monthlyStats = [];
        $currentTime = $startTime;

        while ($currentTime <= $endTime) {
            $monthKey = date('Y-m', $currentTime);
            $monthlyStats[$monthKey] = [
                'month' => $monthKey,
                'label' => $this->monthLabel($currentTime),
                'received' => 0,
                'declined' => 0,
                'published' => 0,
                'inProcess' => 0
            ];
            $currentTime = strtotime('+1 month', $currentTime);
        }

        return $monthlyStats;
    }

    private function initializeAnnualStats(int $startYear, int $endYear): array
    {
        $annualStats = [];

        for ($year = $startYear; $year <= $endYear; $year++) {
            $annualStats[$year] = [
                'year' => $year,
                'label' => (string)$year,
                'received' => 0,
                'declined' => 0,
                'published' => 0,
                'inProcess' => 0,
                'rejectionRate' => 0.0,
                'decided' => 0,
                'decidedRejected' => 0,
            ];
        }

        return $annualStats;
    }

    private function aggregate(int $contextId, array $stats, string $format, string $from, string $to): array
    {
        $inRange = fn(?string $date) => $date && substr($date, 0, 10) >= $from && substr($date, 0, 10) <= $to;
        $period = fn(string $date) => date($format, strtotime($date));

        $submissions = $this->getSubmissions($contextId);
        foreach ($submissions as $submission) {
            $status = (int) $submission->status;

            if ($inRange($submission->date_submitted) && isset($stats[$key = $period($submission->date_submitted)])) {
                $stats[$key]['received']++;
                if (in_array($status, [PKPSubmission::STATUS_QUEUED, PKPSubmission::STATUS_SCHEDULED], true)) {
                    $stats[$key]['inProcess']++;
                }
            }

            if ($status === PKPSubmission::STATUS_PUBLISHED
                && $inRange($submission->date_published)
                && isset($stats[$key = $period($submission->date_published)])
            ) {
                $stats[$key]['published']++;
            }
        }

        $declined = [];
        $decided = [];
        foreach ($this->getDecisions($contextId) as $decision) {
            $submission = $submissions[$decision->submission_id] ?? null;
            if (!$submission) {
                continue;
            }

            $type = (int) $decision->decision;
            $isDecline = in_array($type, self::DECLINE_DECISIONS, true);
            if ($isDecline !== ((int) $submission->status === PKPSubmission::STATUS_DECLINED)) {
                continue;
            }

            if ($isDecline && $inRange($decision->date_decided) && isset($stats[$key = $period($decision->date_decided)])) {
                $declined[$key][$type][$decision->submission_id] = true;
            }

            if ($inRange($submission->date_submitted) && isset($stats[$key = $period($submission->date_submitted)])) {
                $decided[$key][$isDecline ? $type : 'accepted'][$decision->submission_id] = true;
            }
        }

        foreach ($declined as $key => $byType) {
            $stats[$key]['declined'] = array_sum(array_map('count', $byType));
        }

        foreach ($stats as $key => &$periodStats) {
            if (!array_key_exists('rejectionRate', $periodStats)) {
                continue;
            }
            $counts = array_map('count', $decided[$key] ?? []);
            $periodStats['decided'] = array_sum($counts);
            $periodStats['decidedRejected'] = $periodStats['decided'] - ($counts['accepted'] ?? 0);
            $periodStats['rejectionRate'] = $periodStats['decided'] > 0
                ? round($periodStats['decidedRejected'] / $periodStats['decided'] * 100)
                : 0.0;
        }
        unset($periodStats);

        return $stats;
    }

    private function getSubmissions(int $contextId): array
    {
        return DB::table('submissions as s')
            ->leftJoin('publications as pi', fn($q) => $q->where(
                'pi.publication_id',
                fn($q) => $q->from('publications as pi2')
                    ->whereColumn('pi2.submission_id', '=', 's.submission_id')
                    ->where('pi2.status', '=', PKPSubmission::STATUS_PUBLISHED)
                    ->orderBy('pi2.date_published', 'ASC')
                    ->limit(1)
                    ->select('pi2.publication_id')
            ))
            ->where('s.context_id', $contextId)
            ->where('s.submission_progress', '=', '')
            ->where(fn($q) => $q->whereNull('pi.date_published')
                ->orWhere(DB::raw('CAST(s.date_submitted AS DATE)'), '<=', DB::raw('pi.date_published')))
            ->get(['s.submission_id', 's.status', 's.date_submitted', 'pi.date_published'])
            ->keyBy('submission_id')
            ->all();
    }

    private function getDecisions(int $contextId): array
    {
        return DB::table('edit_decisions as ed')
            ->join('submissions as s', 's.submission_id', '=', 'ed.submission_id')
            ->where('s.context_id', $contextId)
            ->whereIn('ed.decision', array_merge(self::ACCEPT_DECISIONS, self::DECLINE_DECISIONS))
            ->get(['ed.submission_id', 'ed.decision', 'ed.date_decided'])
            ->all();
    }
}
