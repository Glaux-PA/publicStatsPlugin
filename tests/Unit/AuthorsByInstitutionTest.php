<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/AuthorsByInstitutionTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class AuthorsByInstitutionTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the count of authors by institution.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\core\Application;
use APP\core\Request;
use APP\plugins\generic\publicStats\services\AuthorReviewerStatsService;
use APP\plugins\generic\publicStats\tests\TestCase;
use PKP\core\Registry;
use PKP\facades\Locale;

final class AuthorsByInstitutionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $application = $this->createStub(Application::class);
        $application->method('getRequest')->willReturn($this->createStub(Request::class));
        Registry::set('application', $application);

        Locale::swap(new class () {
            public function getLocale(): string
            {
                return 'es';
            }
        });
    }

    protected function tearDown(): void
    {
        Registry::delete('application');

        parent::tearDown();
    }

    public function testAnAffiliationInSeveralLanguagesCountsOnce(): void
    {
        $this->assertSame(['Universidad' => 2], $this->institutions([
            $this->row(1, 'en', 'University'),
            $this->row(1, 'es', 'Universidad'),
            $this->row(2, 'es', 'Universidad'),
        ]));
    }

    public function testFallsBackToTheLanguageOfTheSubmission(): void
    {
        $this->assertSame(['Universitat' => 1], $this->institutions([
            $this->row(1, 'en', 'University', submissionLocale: 'ca'),
            $this->row(1, 'es', '', submissionLocale: 'ca'),
            $this->row(1, 'ca', 'Universitat', submissionLocale: 'ca'),
        ]));
    }

    public function testFallsBackToTheFirstNameThatIsNotEmpty(): void
    {
        $this->assertSame(['Université' => 1], $this->institutions([
            $this->row(1, 'en', '', submissionLocale: 'ca'),
            $this->row(1, 'fr', 'Université', submissionLocale: 'ca'),
        ]));
    }

    public function testAffiliationsWithoutNameAreNotCounted(): void
    {
        $this->assertSame([], $this->institutions([]));
        $this->assertSame([], $this->institutions([
            $this->row(1, 'es', null),
            $this->row(2, 'es', ''),
        ]));
    }

    private function row(int $id, string $locale, ?string $name, string $submissionLocale = 'es'): object
    {
        return (object) [
            'author_id' => $id,
            'submission_locale' => $submissionLocale,
            'locale' => $locale,
            'setting_value' => $name,
        ];
    }

    private function institutions(array $rows): array
    {
        $service = (new \ReflectionClass(AuthorReviewerStatsService::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($service, 'countInstitutions');

        return $method->invoke($service, $rows);
    }
}
