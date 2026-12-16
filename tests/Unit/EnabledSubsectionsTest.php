<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/EnabledSubsectionsTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class EnabledSubsectionsTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the enabled subsections.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\PublicStatsPlugin;
use APP\plugins\generic\publicStats\tests\TestCase;

final class EnabledSubsectionsTest extends TestCase
{
    private static function allSubsections(): array
    {
        return array_merge(...array_values(array_map('array_keys', PublicStatsConstants::SUBSECTIONS)));
    }

    private static function pluginWithSettings(array $settings): PublicStatsPlugin
    {
        return new class ($settings) extends PublicStatsPlugin {
            public function __construct(private array $settings)
            {
                parent::__construct();
            }

            public function getSetting($contextId, $name)
            {
                return $this->settings[$name] ?? null;
            }
        };
    }

    public function testEverythingExceptOptInIsEnabledBeforeTheFirstSave(): void
    {
        $enabled = self::pluginWithSettings([])->getEnabledSubsections(1);

        $this->assertSame(
            array_values(array_diff(self::allSubsections(), PublicStatsConstants::OPT_IN_SUBSECTIONS)),
            $enabled
        );
    }

    public function testSavedSelectionIsRespected(): void
    {
        $plugin = self::pluginWithSettings([
            'enabledSubsections' => ['monthly-trends', 'reviewer-list'],
            'knownSubsections' => self::allSubsections(),
        ]);

        $this->assertSame(['monthly-trends', 'reviewer-list'], $plugin->getEnabledSubsections(1));
    }

    public function testSelectionSavedBeforeKnownSubsectionsExistedIsNotExtended(): void
    {
        $plugin = self::pluginWithSettings([
            'enabledSubsections' => ['monthly-trends', 'removed-in-a-later-version'],
        ]);

        $this->assertSame(['monthly-trends'], $plugin->getEnabledSubsections(1));
    }

    public function testSubsectionsThatNoLongerExistAreDropped(): void
    {
        $plugin = self::pluginWithSettings([
            'enabledSubsections' => ['monthly-trends', 'removed-in-a-later-version'],
            'knownSubsections' => self::allSubsections(),
        ]);

        $this->assertSame(['monthly-trends'], $plugin->getEnabledSubsections(1));
    }

    public function testSubsectionsAddedAfterTheLastSaveAreEnabledExceptOptIn(): void
    {
        $known = array_values(array_diff(self::allSubsections(), ['citing-journals', 'reviewer-list']));
        $plugin = self::pluginWithSettings([
            'enabledSubsections' => ['monthly-trends'],
            'knownSubsections' => $known,
        ]);

        $this->assertSame(['monthly-trends', 'citing-journals'], $plugin->getEnabledSubsections(1));
    }

    public function testDisablingEverythingIsKept(): void
    {
        $plugin = self::pluginWithSettings([
            'enabledSubsections' => [],
            'knownSubsections' => self::allSubsections(),
        ]);

        $this->assertSame([], $plugin->getEnabledSubsections(1));
    }
}
