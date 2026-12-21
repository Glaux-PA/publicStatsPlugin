<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/AuthorMatcherTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class AuthorMatcherTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for merging the records of the same author.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\helpers\AuthorMatcher;
use APP\plugins\generic\publicStats\tests\TestCase;

final class AuthorMatcherTest extends TestCase
{
    private static function entry(string $name, array $ids, array $data = []): array
    {
        return $data + [
            'name' => $name,
            'matchName' => $name,
            'email' => null,
            'affiliation' => null,
            'orcid' => null,
            'ids' => $ids,
            'submissionIds' => array_map(fn(int $id) => $id * 10, $ids),
        ];
    }

    public function testSameOrcidUnderDifferentKeysIsMerged(): void
    {
        $result = AuthorMatcher::mergeByOrcid([
            'orcid:0000-0001-2345-6789' => self::entry('Ada Lovelace', [1], ['orcid' => 'https://orcid.org/0000-0001-2345-6789']),
            'name_email:ada_lovelace__examplecom' => self::entry('Ada King Lovelace', [2], ['orcid' => '0000-0001-2345-6789', 'email' => 'ada@example.com']),
        ]);

        $this->assertSame(['orcid:0000-0001-2345-6789'], array_keys($result));
        $merged = $result['orcid:0000-0001-2345-6789'];
        $this->assertSame([1, 2], array_values($merged['ids']));
        $this->assertSame([10, 20], array_values($merged['submissionIds']));
        $this->assertSame('Ada King Lovelace', $merged['name']);
        $this->assertSame('ada@example.com', $merged['email']);
    }

    public function testSimilarNamesWithoutEmailAreMerged(): void
    {
        $result = AuthorMatcher::mergeSimilarAuthorsWithoutEmail([
            'name_only:ada_lovelace' => self::entry('Ada Lovelace', [1]),
            'name_only:ada_lovelace_m' => self::entry('Ada M. Lovelace', [2], ['affiliation' => 'University of London']),
        ]);

        $this->assertCount(1, $result);
        $merged = reset($result);
        $this->assertSame([1, 2], $merged['ids']);
        $this->assertSame('Ada M. Lovelace', $merged['name']);
        $this->assertSame('University of London', $merged['affiliation']);
    }

    public function testDifferentFirstNamesAreNotMerged(): void
    {
        $result = AuthorMatcher::mergeSimilarAuthorsWithoutEmail([
            'name_only:ada_lovelace' => self::entry('Ada Lovelace', [1]),
            'name_only:ana_lovelace' => self::entry('Ana Lovelace', [2]),
        ]);

        $this->assertCount(2, $result);
    }

    public function testAuthorsWithEmailAreNotMergedByName(): void
    {
        $result = AuthorMatcher::mergeSimilarAuthorsWithoutEmail([
            'name_email:ada_lovelace__examplecom' => self::entry('Ada Lovelace', [1], ['email' => 'ada@example.com']),
            'name_only:ada_lovelace' => self::entry('Ada Lovelace', [2]),
        ]);

        $this->assertCount(2, $result);
    }
}
