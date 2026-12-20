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

use APP\core\Services;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use PKP\decision\Decision;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\services\BaseStatsService;

class DecisionStatsService extends BaseStatsService
{
    private const AFTER_REVIEW_DECISIONS = [
        Decision::ACCEPT,
        Decision::PENDING_REVISIONS,
        Decision::RESUBMIT,
        Decision::DECLINE,
    ];

    public function getFirstDecisionStats(
        int $contextId,
        ?string $dateStart = null,
        ?string $dateEnd = null
    ): array {
        $dateRange = $this->getDateRange($dateStart, $dateEnd);

        return $this->getOjsDaysToDecision(
            $contextId,
            strtotime($dateRange['start']),
            strtotime($dateRange['end'])
        );
    }

    public function getAcceptancePublicationStats(
        int $contextId,
        ?string $dateStart = null,
        ?string $dateEnd = null
    ): array {
        $dateRange = $this->getDateRange($dateStart, $dateEnd);
        $dateStart = $dateRange['start'];
        $dateEnd = $dateRange['end'];

        $startTime = strtotime($dateStart);
        $endTime = strtotime($dateEnd);

        $submissions = Repo::submission()
            ->getCollector()
            ->filterByContextIds([$contextId])
            ->filterByStatus([\APP\submission\Submission::STATUS_PUBLISHED])
            ->getMany();

        $submissionIds = [];
        foreach ($submissions as $s) {
            $submissionIds[] = $s->getId();
        }
        $reviewStatus = $this->getReviewStatusForSubmissions($submissionIds);

        $publicationData = $this->processPublications(
            $submissions,
            $reviewStatus,
            $startTime,
            $endTime
        );

        return $this->calculatePublicationAverages($publicationData);
    }

    private function getReviewStatusForSubmissions(array $submissionIds): array
    {
        $hasReviewBySubmission = array_fill_keys($submissionIds, false);

        if (empty($submissionIds)) {
            return ['hasReview' => $hasReviewBySubmission];
        }

        $roundRows = DB::table('review_rounds')
            ->whereIn('submission_id', $submissionIds)
            ->get(['submission_id']);

        foreach ($roundRows as $row) {
            $hasReviewBySubmission[(int) $row->submission_id] = true;
        }

        return ['hasReview' => $hasReviewBySubmission];
    }

    private function processPublications(
        iterable $submissions,
        array $reviewStatus,
        int $startTime,
        int $endTime
    ): array {
        $publicationData = [];

        foreach ($submissions as $submission) {
            $dateSubmitted = $submission->getData('dateSubmitted');
            if (!$dateSubmitted) {
                continue;
            }

            $datePublished = collect($submission->getData('publications'))
                ->filter(fn($publication) => $publication->getData('status') === \APP\submission\Submission::STATUS_PUBLISHED)
                ->map(fn($publication) => $publication->getData('datePublished'))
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

            $submissionId = $submission->getId();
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
