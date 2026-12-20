<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/DataAccuracyTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class DataAccuracyTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the accuracy of languages, authors and countries.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\author\Author;
use APP\plugins\generic\publicStats\services\AuthorStatsService;
use APP\plugins\generic\publicStats\services\LanguageStatsService;
use APP\plugins\generic\publicStats\tests\TestCase;
use PKP\facades\Locale;
use Sokil\IsoCodes\IsoCodesFactory;
use Sokil\IsoCodes\TranslationDriver\DummyDriver;

final class DataAccuracyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useLocale('es');
    }

    public function testLocaleVariantsOfAnArticleCountOnce(): void
    {
        $result = $this->invoke(LanguageStatsService::class, 'countByLanguage', [
            (object) ['submission_id' => 1, 'locale' => 'es_ES'],
            (object) ['submission_id' => 1, 'locale' => 'es_MX'],
            (object) ['submission_id' => 2, 'locale' => 'es_MX'],
            (object) ['submission_id' => 2, 'locale' => 'en'],
        ]);

        $this->assertSame(['es' => 2, 'en' => 1], array_column($result, 'count', 'code'));
    }

    public function testLocaleVariantsOfAnArticleCountOncePerYear(): void
    {
        $result = $this->invoke(LanguageStatsService::class, 'buildTrends', [
            (object) ['submission_id' => 2, 'locale' => 'en', 'pub_year' => 2024],
            (object) ['submission_id' => 1, 'locale' => 'es_ES', 'pub_year' => 2023],
            (object) ['submission_id' => 1, 'locale' => 'es_MX', 'pub_year' => 2023],
            (object) ['submission_id' => 2, 'locale' => 'es_MX', 'pub_year' => 2024],
        ]);

        $this->assertSame([2023, 2024], $result['labels']);
        $this->assertSame(['es' => [1, 1], 'en' => [0, 1]], array_column($result['series'], 'data', 'code'));
    }

    public function testAuthorKeyDoesNotDependOnTheLanguageOfThePage(): void
    {
        $author = $this->author(['es' => ['José', 'García'], 'en' => ['Joseph', 'Garcia Smith']], 'es');

        $keys = [];
        foreach (['es', 'en', 'fr'] as $locale) {
            $this->useLocale($locale);
            $keys[] = $this->invoke(AuthorStatsService::class, 'createAuthorKey', $author);
        }

        $this->assertSame(['name_only:garcia_jose'], array_values(array_unique($keys)));
    }

    public function testAuthorsWithoutNameInTheSubmissionLanguageAreNotMixed(): void
    {
        $first = $this->invoke(AuthorStatsService::class, 'createAuthorKey', $this->author(['en' => ['Ada', 'Lovelace']], 'es'));
        $second = $this->invoke(AuthorStatsService::class, 'createAuthorKey', $this->author(['en' => ['Alan', 'Turing']], 'es'));

        $this->assertSame('name_only:ada_lovelace', $first);
        $this->assertSame('name_only:alan_turing', $second);
    }

    public function testEveryCountryCanBeDrawnOnTheMap(): void
    {
        preg_match_all('/\b([A-Z]{2}): \[(-?[\d.]+), (-?[\d.]+)\]/', (string) file_get_contents(self::pluginPath('templates/js/statistics-maps.js')), $matches, PREG_SET_ORDER);
        $codes = array_column($matches, 1);

        $countries = [];
        foreach ((new IsoCodesFactory(null, new DummyDriver()))->getCountries() as $country) {
            $countries[] = $country->getAlpha2();
        }

        $this->assertSame([], array_values(array_diff($countries, $codes)), 'Countries without coordinates');
        $this->assertSame([], array_keys(array_filter(array_count_values($codes), fn(int $count) => $count > 1)), 'Duplicated countries');
        foreach ($matches as [, $code, $latitude, $longitude]) {
            $this->assertTrue(abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180, $code);
        }
    }

    private function useLocale(string $locale): void
    {
        Locale::swap(new class ($locale) {
            public function __construct(private readonly string $locale)
            {
            }

            public function getLocale(): string
            {
                return $this->locale;
            }
        });
    }

    private function author(array $names, string $submissionLocale): Author
    {
        $author = new Author();
        foreach ($names as $locale => [$givenName, $familyName]) {
            $author->setGivenName($givenName, $locale);
            $author->setFamilyName($familyName, $locale);
        }
        $author->setData('submissionLocale', $submissionLocale);
        $author->setData('locale', $submissionLocale);

        return $author;
    }

    private function invoke(string $class, string $method, mixed $argument): mixed
    {
        $service = (new \ReflectionClass($class))->newInstanceWithoutConstructor();

        return (new \ReflectionMethod($service, $method))->invoke($service, $argument);
    }
}
