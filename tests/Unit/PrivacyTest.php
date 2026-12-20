<?php

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\services\AuthorStatsService;
use APP\plugins\generic\publicStats\services\CsvExporter;
use APP\plugins\generic\publicStats\services\DecisionStatsService;
use APP\plugins\generic\publicStats\services\StatisticsService;
use APP\plugins\generic\publicStats\tests\TestCase;
use Illuminate\Container\Container;
use PKP\decision\Decision;

final class PrivacyTest extends TestCase
{
    public function testPublicAuthorKeysDoNotExposeTheEmailDomain(): void
    {
        $internalKey = $this->authorKey('Ana García', 'ana@example.org');
        $map = $this->publicKeys([
            $internalKey => ['ids' => [42, 7]],
            'orcid:0000-0002-1825-0097' => ['ids' => [3]],
            'name_only:ana_lopez' => ['ids' => [5]],
        ]);

        $this->assertSame(['author:7', 'orcid:0000-0002-1825-0097', 'name_only:ana_lopez'], array_keys($map));
        foreach (array_keys($map) as $key) {
            $this->assertStringNotContainsString('example', $key);
            $this->assertSame($key, InputValidator::validateAuthorKey($key));
        }
    }

    public function testAuthorsAreStillGroupedByNameAndDomain(): void
    {
        $this->assertSame(
            $this->authorKey('Ana García', 'ana@example.org'),
            $this->authorKey('García Ana', 'a.garcia@EXAMPLE.org')
        );
        $this->assertNotSame(
            $this->authorKey('Ana García', 'ana@example.org'),
            $this->authorKey('Ana García', 'ana@other.org')
        );
    }

    public function testFirstDecisionRowsAreAnonymousAndUseTheEarliestDecision(): void
    {
        Container::getInstance()->instance('translator', new class {
            public function get(string $key): string
            {
                return $key;
            }
        });

        $service = (new \ReflectionClass(DecisionStatsService::class))->newInstanceWithoutConstructor();
        $rows = (new \ReflectionMethod($service, 'firstDecisionRows'))->invoke($service, [
            (object) ['submission_id' => 7, 'decision' => Decision::DECLINE, 'date_decided' => '2024-05-01 10:00:00', 'date_submitted' => '2024-03-01 09:00:00'],
            (object) ['submission_id' => 7, 'decision' => Decision::EXTERNAL_REVIEW, 'date_decided' => '2024-03-11 10:00:00', 'date_submitted' => '2024-03-01 09:00:00'],
            (object) ['submission_id' => 8, 'decision' => Decision::INITIAL_DECLINE, 'date_decided' => '2024-04-02 12:00:00', 'date_submitted' => '2024-04-01 08:00:00'],
            (object) ['submission_id' => 9, 'decision' => Decision::ACCEPT, 'date_decided' => '2024-01-02 12:00:00', 'date_submitted' => '2024-01-01 08:00:00'],
        ], 2);

        $this->assertSame([
            ['date_submitted' => '2024-04-01', 'date_decided' => '2024-04-02', 'days_to_decision' => 1, 'decision_type' => 'plugins.generic.publicStats.decision.declined'],
            ['date_submitted' => '2024-03-01', 'date_decided' => '2024-03-11', 'days_to_decision' => 10, 'decision_type' => 'plugins.generic.publicStats.decision.sentToReview'],
        ], $rows);
    }

    public function testFirstDecisionCsvHasNoSubmissionIdentifiers(): void
    {
        $csv = $this->exporter([
            'days_reviewed' => 79,
            'days_all' => 9,
            'count_reviewed' => 54,
            'count_all' => 85,
            'decisions' => [['date_submitted' => '2024-03-01', 'decision_type' => 'Declined', 'date_decided' => '2024-03-11', 'days_to_decision' => 10]],
        ], 'getFirstDecisionStats')->firstDecision(1, null);

        $this->assertSame(['Metric', 'Value'], $csv['headers']);
        $this->assertSame([79, 9, 54, 85], array_column(array_slice($csv['rows'], 0, 4), 1));
        $this->assertSame(['2024-03-01', 'Declined', '2024-03-11', 10], end($csv['rows']));
    }

    public function testAcceptancePublicationCsvListsPublishedArticles(): void
    {
        $csv = $this->exporter([
            'average_days_reviewed' => 120.5,
            'average_days_all' => 100.0,
            'count_reviewed' => 10,
            'count_all' => 12,
            'publications' => [['title' => 'An article', 'url' => null, 'date_submitted' => '2024-01-01', 'date_published' => '2024-03-01', 'days_to_publication' => 60]],
        ], 'getAcceptancePublicationStats')->acceptancePublication(1, null);

        $this->assertSame(['Metric', 'Value'], $csv['headers']);
        $this->assertSame([120.5, 100.0, 10, 12], array_column(array_slice($csv['rows'], 0, 4), 1));
        $this->assertSame(['An article', '2024-01-01', '2024-03-01', 60], end($csv['rows']));
    }

    private function authorKey(string $fullName, string $email): string
    {
        $author = new class ($fullName, $email) {
            public function __construct(private string $fullName, private string $email)
            {
            }

            public function getOrcid(): ?string
            {
                return null;
            }

            public function getDefaultLocale(): ?string
            {
                return 'es';
            }

            public function getFullName(): string
            {
                return $this->fullName;
            }

            public function getEmail(): string
            {
                return $this->email;
            }
        };

        $service = (new \ReflectionClass(AuthorStatsService::class))->newInstanceWithoutConstructor();

        return (new \ReflectionMethod($service, 'createAuthorKey'))->invoke($service, $author);
    }

    private function publicKeys(array $authorMap): array
    {
        $service = (new \ReflectionClass(AuthorStatsService::class))->newInstanceWithoutConstructor();

        return (new \ReflectionMethod($service, 'withPublicKeys'))->invoke($service, $authorMap);
    }

    private function exporter(array $stats, string $method): CsvExporter
    {
        $decisionService = $this->createMock(DecisionStatsService::class);
        $decisionService->method($method)->willReturn($stats);

        $exporter = (new \ReflectionClass(CsvExporter::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(CsvExporter::class, 'decisionService'))->setValue($exporter, $decisionService);

        $statsService = $this->createMock(StatisticsService::class);
        $statsService->method('yearRange')->willReturn(['start' => '20240101', 'end' => '20241231']);
        (new \ReflectionProperty(CsvExporter::class, 'statsService'))->setValue($exporter, $statsService);

        return $exporter;
    }
}
