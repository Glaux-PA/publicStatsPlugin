<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/YearRangeTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class YearRangeTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the date range of a selected year.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\services\BaseStatsService;
use APP\plugins\generic\publicStats\tests\TestCase;

final class YearRangeTest extends TestCase
{
    private function yearRange(string $year): array
    {
        return (new class extends BaseStatsService {})->yearRange(1, $year);
    }

    public function testPastYearCoversTheWholeYear(): void
    {
        $this->assertSame(['start' => '20200101', 'end' => '20201231'], $this->yearRange('2020'));
    }

    public function testCurrentYearEndsYesterday(): void
    {
        $year = date('Y');
        $expectedEnd = max($year . '0101', date('Ymd', strtotime('yesterday')));

        $this->assertSame(['start' => $year . '0101', 'end' => $expectedEnd], $this->yearRange($year));
    }

    public function testFutureYearHasNoMonthsAhead(): void
    {
        $year = (string) ((int) date('Y') + 1);

        $this->assertSame(['start' => $year . '0101', 'end' => $year . '0101'], $this->yearRange($year));
    }
}
