<?php

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\services\AuthorStatsService;
use APP\plugins\generic\publicStats\services\CsvExporter;
use APP\plugins\generic\publicStats\services\DecisionStatsService;
use APP\plugins\generic\publicStats\tests\TestCase;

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

    public function testFirstDecisionCsvOnlyContainsAggregates(): void
    {
        $csv = $this->exporter([
            'days_reviewed' => 79,
            'days_all' => 9,
            'count_reviewed' => 54,
            'count_all' => 85,
            'decisions' => [['submission_id' => 1234, 'recommendation' => 2]],
        ], 'getFirstDecisionStats')->firstDecision(1, null);

        $this->assertSame(['Metric', 'Value'], $csv['headers']);
        $this->assertSame([79, 9, 54, 85], array_column($csv['rows'], 1));
    }

    public function testAcceptancePublicationCsvOnlyContainsAggregates(): void
    {
        $csv = $this->exporter([
            'average_days_reviewed' => 120.5,
            'average_days_all' => 100.0,
            'count_reviewed' => 10,
            'count_all' => 12,
            'publications' => [['submission_id' => 1234]],
        ], 'getAcceptancePublicationStats')->acceptancePublication(1, null);

        $this->assertSame(['Metric', 'Value'], $csv['headers']);
        $this->assertSame([120.5, 100.0, 10, 12], array_column($csv['rows'], 1));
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

        return $exporter;
    }
}
