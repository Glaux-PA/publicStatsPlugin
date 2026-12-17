<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/DecisionStatsServiceTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class DecisionStatsServiceTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the days from submission to publication.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\services\DecisionStatsService;
use APP\plugins\generic\publicStats\tests\TestCase;
use APP\publication\Publication;
use APP\submission\Submission;

final class DecisionStatsServiceTest extends TestCase
{
    public function testUsesTheFirstPublishedVersion(): void
    {
        $rows = $this->process([
            $this->submission(1, '2024-01-01 10:00:00', [
                [Submission::STATUS_PUBLISHED, '2024-09-01'],
                [Submission::STATUS_PUBLISHED, '2024-03-01'],
                [Submission::STATUS_QUEUED, null],
            ]),
        ]);

        $this->assertCount(1, $rows);
        $this->assertSame('2024-03-01', $rows[0]['date_published']);
        $this->assertSame(60, $rows[0]['days_to_publication']);
    }

    public function testIgnoresVersionsThatAreNotPublished(): void
    {
        $rows = $this->process([
            $this->submission(1, '2024-01-01 10:00:00', [
                [Submission::STATUS_QUEUED, '2024-02-01'],
                [Submission::STATUS_PUBLISHED, '2024-05-01'],
            ]),
        ]);

        $this->assertSame('2024-05-01', $rows[0]['date_published']);
    }

    public function testFiltersByTheFirstPublicationDate(): void
    {
        $rows = $this->process([
            $this->submission(1, '2022-06-01 10:00:00', [
                [Submission::STATUS_PUBLISHED, '2023-01-15'],
                [Submission::STATUS_PUBLISHED, '2024-04-01'],
            ]),
        ]);

        $this->assertSame([], $rows);
    }

    private function process(array $submissions): array
    {
        $service = (new \ReflectionClass(DecisionStatsService::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($service, 'processPublications');

        return $method->invoke(
            $service,
            $submissions,
            ['hasReview' => [], 'reviews' => []],
            strtotime('2024-01-01'),
            strtotime('2024-12-31 23:59:59')
        );
    }

    private function submission(int $id, string $dateSubmitted, array $versions): Submission
    {
        $publications = [];
        foreach ($versions as $i => [$status, $datePublished]) {
            $publication = new Publication();
            $publication->setData('id', $id * 10 + $i);
            $publication->setData('status', $status);
            $publication->setData('datePublished', $datePublished);
            $publications[] = $publication;
        }

        $submission = new Submission();
        $submission->setData('id', $id);
        $submission->setData('dateSubmitted', $dateSubmitted);
        $submission->setData('publications', collect($publications));

        return $submission;
    }
}
