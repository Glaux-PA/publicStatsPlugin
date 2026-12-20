<?php

/**
 * @file plugins/generic/publicStats/services/DecisionStatsService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class DecisionStatsService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Service for editorial decision timing statistics.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use APP\core\Application;
use APP\core\Services;
use Illuminate\Support\Facades\DB;
use PKP\core\PKPRequest;
use PKP\decision\Decision;
use PKP\submission\PKPSubmission;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\services\BaseStatsService;

class DecisionStatsService extends BaseStatsService
{
    private const DECLINE_DECISIONS = [
        Decision::DECLINE,
        Decision::INITIAL_DECLINE,
        Decision::DECLINE_INTERNAL,
    ];

    private const AFTER_REVIEW_DECISIONS = [
        Decision::ACCEPT,
        Decision::PENDING_REVISIONS,
        Decision::RESUBMIT,
        Decision::DECLINE,
    ];

    public function getFirstDecisionStats(
        int $contextId,
        ?string $dateStart = null,
        ?string $dateEnd = null,
        ?int $limit = 30
    ): array {
        $dateRange = $this->getDateRange($dateStart, $dateEnd);
        $startTime = strtotime($dateRange['start']);
        $endTime = strtotime($dateRange['end']);

        return array_merge(
            $this->getOjsDaysToDecision($contextId, $startTime, $endTime),
            ['decisions' => $this->firstDecisionRows($this->getDecisionRows($contextId, $startTime, $endTime), $limit)]
        );
    }

    public function getAcceptancePublicationStats(
        int $contextId,
        ?string $dateStart = null,
        ?string $dateEnd = null,
        ?PKPRequest $request = null,
        ?int $limit = 30
    ): array {
        $dateRange = $this->getDateRange($dateStart, $dateEnd);
        $startTime = strtotime($dateRange['start']);
        $endTime = strtotime($dateRange['end']);

        $publicationData = $this->processPublications(
            $this->getPublishedSubmissionRows($contextId),
            $this->getReviewStatus($contextId),
            $startTime,
            $endTime
        );

        return array_merge(
            $this->calculatePublicationAverages($publicationData),
            ['publications' => $this->publicationRows($publicationData, $request, $limit)]
        );
    }

    private function getPublishedSubmissionRows(int $contextId): array
    {
        $rows = DB::table('submissions as s')
            ->join('publications as p', 'p.submission_id', '=', 's.submission_id')
            ->where('s.context_id', $contextId)
            ->where('s.status', PKPSubmission::STATUS_PUBLISHED)
            ->orderByDesc('s.date_submitted')
            ->get(['s.submission_id', 's.date_submitted', 'p.status', 'p.date_published']);

        $submissions = [];
        foreach ($rows as $row) {
            $id = (int) $row->submission_id;
            $submissions[$id] ??= ['submission_id' => $id, 'date_submitted' => $row->date_submitted, 'publications' => []];
            $submissions[$id]['publications'][] = ['status' => (int) $row->status, 'date_published' => $row->date_published];
        }

        return $submissions;
    }

    private function getReviewStatus(int $contextId): array
    {
        $reviewed = DB::table('review_rounds as rr')
            ->join('submissions as s', 's.submission_id', '=', 'rr.submission_id')
            ->where('s.context_id', $contextId)
            ->distinct()
            ->pluck('rr.submission_id')
            ->all();

        return ['hasReview' => array_fill_keys(array_map('intval', $reviewed), true)];
    }

    private function publicationRows(array $publicationData, ?PKPRequest $request, ?int $limit): array
    {
        $publicationData = $limit === null ? $publicationData : array_slice($publicationData, 0, $limit);
        $ids = array_column($publicationData, 'submission_id');
        $titles = $this->resolveTitles($ids);
        $urlPaths = $request && $ids
            ? DB::table('submissions as s')
                ->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')
                ->whereIn('s.submission_id', $ids)
                ->pluck('p.url_path', 's.submission_id')
                ->all()
            : [];

        $rows = [];
        foreach ($publicationData as $data) {
            $id = $data['submission_id'];
            $rows[] = [
                'title' => $titles[$id] ?? '',
                'url' => $request
                    ? $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [($urlPaths[$id] ?? null) ?: $id])
                    : null,
                'date_submitted' => $data['date_submitted'],
                'date_published' => $data['date_published'],
                'days_to_publication' => $data['days_to_publication'],
            ];
        }

        return $rows;
    }

    private function getDecisionRows(int $contextId, int $startTime, int $endTime): array
    {
        return DB::table('edit_decisions as ed')
            ->join('submissions as s', 's.submission_id', '=', 'ed.submission_id')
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
            ->whereBetween('s.date_submitted', [date('Y-m-d 00:00:00', $startTime), date('Y-m-d 23:59:59', $endTime)])
            ->whereNotNull('ed.date_decided')
            ->get(['ed.submission_id', 'ed.decision', 'ed.date_decided', 's.date_submitted'])
            ->all();
    }

    private function firstDecisionRows(iterable $rows, ?int $limit): array
    {
        $first = [];
        foreach ($rows as $row) {
            $current = $first[$row->submission_id] ?? null;
            if ($current === null || $row->date_decided < $current->date_decided) {
                $first[$row->submission_id] = $row;
            }
        }

        $result = [];
        foreach ($first as $row) {
            $submitted = new \DateTimeImmutable(substr((string) $row->date_submitted, 0, 10));
            $decided = new \DateTimeImmutable(substr((string) $row->date_decided, 0, 10));
            $interval = $submitted->diff($decided);
            if ($interval->invert) {
                continue;
            }
            $result[] = [
                'date_submitted' => $submitted->format('Y-m-d'),
                'date_decided' => $decided->format('Y-m-d'),
                'days_to_decision' => (int) $interval->days,
                'decision_type' => $this->getDecisionTypeName((int) $row->decision),
            ];
        }

        usort($result, fn($a, $b) => strcmp($b['date_decided'], $a['date_decided']));

        return $limit === null ? $result : array_slice($result, 0, $limit);
    }

    private function getDecisionTypeName(int $decisionType): string
    {
        $acceptDecisions = [
            Decision::ACCEPT,
            Decision::ACCEPT_INTERNAL,
            Decision::SKIP_EXTERNAL_REVIEW,
            Decision::SKIP_INTERNAL_REVIEW,
        ];

        $revisionDecisions = [
            Decision::PENDING_REVISIONS,
            Decision::RESUBMIT,
            Decision::PENDING_REVISIONS_INTERNAL,
            Decision::RESUBMIT_INTERNAL,
        ];

        $reviewDecisions = [
            Decision::EXTERNAL_REVIEW,
            Decision::INTERNAL_REVIEW,
            Decision::NEW_EXTERNAL_ROUND,
            Decision::NEW_INTERNAL_ROUND,
        ];

        if (in_array($decisionType, $acceptDecisions)) {
            return __('plugins.generic.publicStats.decision.accepted');
        } elseif (in_array($decisionType, self::DECLINE_DECISIONS)) {
            return __('plugins.generic.publicStats.decision.declined');
        } elseif (in_array($decisionType, $revisionDecisions)) {
            return __('plugins.generic.publicStats.decision.revisions');
        } elseif (in_array($decisionType, $reviewDecisions)) {
            return __('plugins.generic.publicStats.decision.sentToReview');
        } elseif ($decisionType === Decision::SEND_TO_PRODUCTION) {
            return __('plugins.generic.publicStats.decision.sentToProduction');
        }

        return __('plugins.generic.publicStats.decision.other');
    }

    private function processPublications(
        iterable $submissions,
        array $reviewStatus,
        int $startTime,
        int $endTime
    ): array {
        $publicationData = [];

        foreach ($submissions as $submission) {
            $dateSubmitted = $submission['date_submitted'];
            if (!$dateSubmitted) {
                continue;
            }

            $datePublished = collect($submission['publications'])
                ->filter(fn($publication) => $publication['status'] === PKPSubmission::STATUS_PUBLISHED)
                ->map(fn($publication) => $publication['date_published'])
                ->filter()
                ->min();
            if (!$datePublished) {
                continue;
            }

            $submissionTime = strtotime($dateSubmitted);
            $publishedTime = strtotime($datePublished);

            if ($publishedTime < $startTime || $publishedTime > $endTime) {
                continue;
            }

            // Normalize for accurate day calculation
            $submissionTimeNormalized = strtotime(date('Y-m-d 00:00:00', $submissionTime));
            $publishedTimeNormalized = strtotime(date('Y-m-d 00:00:00', $publishedTime));

            $daysToPublication = (int) floor(
                ($publishedTimeNormalized - $submissionTimeNormalized) / (60 * 60 * 24)
            );

            if ($daysToPublication < 0) {
                continue;
            }

            $submissionId = $submission['submission_id'];
            $hasReview = $reviewStatus['hasReview'][$submissionId] ?? false;

            $publicationData[] = [
                'submission_id' => $submissionId,
                'date_submitted' => date('Y-m-d', $submissionTime),
                'date_published' => date('Y-m-d', $publishedTime),
                'days_to_publication' => $daysToPublication,
                'has_review' => $hasReview
            ];
        }

        usort(
            $publicationData,
            fn($a, $b) =>
            strtotime($b['date_published']) - strtotime($a['date_published'])
        );

        return $publicationData;
    }

    private function getOjsDaysToDecision(int $contextId, int $startTime, int $endTime): array
    {
        $editorialStats = Services::get('editorialStats');
        $args = [
            'contextIds' => [$contextId],
            'dateStart' => date('Y-m-d', $startTime),
            'dateEnd' => date('Y-m-d', $endTime),
        ];
        $all = $editorialStats->getDaysToDecisions([], $args);
        $reviewed = $editorialStats->getDaysToDecisions(self::AFTER_REVIEW_DECISIONS, $args);
        $daysForMost = fn(array $days) => empty($days) ? 0 : (int) $editorialStats->calculateDaysToDecisionRate($days, 0.8);

        return [
            'days_reviewed' => $daysForMost($reviewed),
            'days_all' => $daysForMost($all),
            'count_reviewed' => count($reviewed),
            'count_all' => count($all),
        ];
    }

    private function calculatePublicationAverages(array $publicationData): array
    {
        $totalDaysReviewed = 0;
        $countReviewed = 0;
        $totalDaysAll = 0;
        $countAll = count($publicationData);

        foreach ($publicationData as $data) {
            $totalDaysAll += $data['days_to_publication'];

            if ($data['has_review']) {
                $totalDaysReviewed += $data['days_to_publication'];
                $countReviewed++;
            }
        }

        return [
            'average_days_reviewed' => $countReviewed > 0
                ? round($totalDaysReviewed / $countReviewed, 1)
                : 0,
            'average_days_all' => $countAll > 0
                ? round($totalDaysAll / $countAll, 1)
                : 0,
            'count_reviewed' => $countReviewed,
            'count_all' => $countAll,
        ];
    }
}
