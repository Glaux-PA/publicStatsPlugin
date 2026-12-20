<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/ColorHelperTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ColorHelperTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the color variants.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\ColorHelper;
use APP\plugins\generic\publicStats\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ColorHelperTest extends TestCase
{
    public function testVariantsForSixDigitColor(): void
    {
        $this->assertSame([
            'primary' => '#336699',
            'light' => '#3972ab',
            'dark' => '#274f76',
            'darker' => '#214263',
            'rgb' => '51, 102, 153',
        ], ColorHelper::calculateVariants('#336699'));
    }

    public function testShorthandAndUppercaseAreNormalised(): void
    {
        $this->assertSame(
            ColorHelper::calculateVariants('#336699'),
            ColorHelper::calculateVariants('369')
        );
        $this->assertSame('#aabbcc', ColorHelper::calculateVariants('#AABBCC')['primary']);
    }

    public static function invalidColors(): array
    {
        return [
            'empty' => [''],
            'named colour' => ['red'],
            'too long' => ['#1234567'],
            'non-hex digit' => ['#12345g'],
            'css injection' => ['#123456;background:url(x)'],
        ];
    }

    #[DataProvider('invalidColors')]
    public function testInvalidColorFallsBackToDefaults(string $color): void
    {
        $this->assertSame(ColorHelper::getDefaultVariants(), ColorHelper::calculateVariants($color));
    }

    public function testChannelsAreClampedAtWhiteAndBlack(): void
    {
        $this->assertSame('#ffffff', ColorHelper::calculateVariants('#ffffff')['light']);
        $this->assertSame('#000000', ColorHelper::calculateVariants('#000000')['darker']);
    }

    public function testHexToRgb(): void
    {
        $this->assertSame(['r' => 255, 'g' => 0, 'b' => 170], ColorHelper::hexToRgb('#FF00aa'));
        $this->assertSame(['r' => 255, 'g' => 0, 'b' => 170], ColorHelper::hexToRgb('f0a'));
        $this->assertNull(ColorHelper::hexToRgb('#xyz'));
    }

    public function testRgbToHexClampsOutOfRangeChannels(): void
    {
        $this->assertSame('#ff0010', ColorHelper::rgbToHex(300, -20, 16));
    }

    public static function chartColors(): array
    {
        return [
            'default' => ['#8b2635', '#36a2eb'],
            'green' => ['#2e7d32', '#36a2eb'],
            'dark blue' => ['#002c5f', '#f39c12'],
            'light blue' => ['#36a2eb', '#f39c12'],
            'grey' => ['#555555', '#36a2eb'],
        ];
    }

    #[DataProvider('chartColors')]
    public function testChartColorsStartAtThePrimaryAndGetLighter(string $hex, string $secondary): void
    {
        $colors = ColorHelper::calculateChartColors($hex);

        $this->assertSame($hex, $colors['primary']);
        $this->assertSame($secondary, $colors['secondary']);
        $this->assertCount(5, $colors['scale']);
        $this->assertSame($hex, $colors['scale'][0]);

        $brightness = array_map(fn(string $color) => array_sum(ColorHelper::hexToRgb($color)), $colors['scale']);
        $sorted = $brightness;
        sort($sorted);
        $this->assertSame($sorted, $brightness);
        $this->assertCount(5, array_unique($brightness));
    }

    public function testVeryLightPrimaryStillGivesFiveDifferentSteps(): void
    {
        foreach (['#ffffff', '#ffff99', '#000000'] as $hex) {
            $this->assertCount(5, array_unique(ColorHelper::calculateChartColors($hex)['scale']), $hex);
        }
    }
}
