<?php

/**
 * @file plugins/generic/publicStats/classes/ColorHelper.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ColorHelper
 * @ingroup plugins_generic_publicStats
 *
 * @brief Helper class for color manipulation and variant generation.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\classes;

class ColorHelper
{
    /** @var string Default primary color (burgundy) */
    public const DEFAULT_COLOR = '#8b2635';

    /**
     * @param string $hex Hex color (e.g., '#8b2635' or '8b2635')
     * @return array Associative array with keys: primary, light, dark, darker, rgb
     */
    public static function calculateVariants(string $hex): array
    {
        $hex = strtolower(ltrim($hex, '#'));

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (!preg_match('/^[a-f0-9]{6}$/', $hex)) {
            return self::getDefaultVariants();
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return [
            'primary' => "#{$hex}",
            'light' => self::adjustBrightness($r, $g, $b, 1.12),   // ~12% lighter
            'dark' => self::adjustBrightness($r, $g, $b, 0.77),    // ~23% darker
            'darker' => self::adjustBrightness($r, $g, $b, 0.65),  // ~35% darker
            'rgb' => "{$r}, {$g}, {$b}"
        ];
    }

    /**
     * @param float $factor >1 = lighter, <1 = darker
     */
    private static function adjustBrightness(int $r, int $g, int $b, float $factor): string
    {
        $newR = (int) round(min(255, max(0, $r * $factor)));
        $newG = (int) round(min(255, max(0, $g * $factor)));
        $newB = (int) round(min(255, max(0, $b * $factor)));

        return sprintf('#%02x%02x%02x', $newR, $newG, $newB);
    }

    public static function getDefaultVariants(): array
    {
        return [
            'primary' => '#8b2635',
            'light' => '#9b3645',
            'dark' => '#6b1e2a',
            'darker' => '#5b1620',
            'rgb' => '139, 38, 53'
        ];
    }

    public static function calculateChartColors(string $hex): array
    {
        $variants = self::calculateVariants($hex);
        $rgb = self::hexToRgb($variants['primary']);
        [$hue, $saturation, $lightness] = self::rgbToHsl($rgb['r'], $rgb['g'], $rgb['b']);

        $start = min($lightness, 0.6);
        $hueDistance = abs($hue - 204);
        $isBlue = $saturation > 0.15 && min($hueDistance, 360 - $hueDistance) < 35;

        return [
            'primary' => $variants['primary'],
            'dark' => $variants['dark'],
            'secondary' => $isBlue ? '#f39c12' : '#36a2eb',
            'scale' => array_map(
                fn(float $step) => self::hslToHex($hue, $saturation, $start + (0.92 - $start) * $step),
                [0, 0.3, 0.53, 0.73, 0.92]
            ),
        ];
    }

    private static function rgbToHsl(int $r, int $g, int $b): array
    {
        [$r, $g, $b] = [$r / 255, $g / 255, $b / 255];
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;
        $lightness = ($max + $min) / 2;

        if ($delta < 0.00001) {
            return [0.0, 0.0, $lightness];
        }

        $hue = match ($max) {
            $r => ($g - $b) / $delta,
            $g => ($b - $r) / $delta + 2,
            default => ($r - $g) / $delta + 4,
        };

        return [
            fmod($hue * 60 + 360, 360),
            $delta / (1 - abs(2 * $lightness - 1)),
            $lightness,
        ];
    }

    private static function hslToHex(float $hue, float $saturation, float $lightness): string
    {
        $amplitude = $saturation * min($lightness, 1 - $lightness);
        $channel = function (int $offset) use ($hue, $lightness, $amplitude): int {
            $k = fmod($offset + $hue / 30, 12);
            return (int) round(255 * ($lightness - $amplitude * max(-1, min($k - 3, 9 - $k, 1))));
        };

        return self::rgbToHex($channel(0), $channel(8), $channel(4));
    }

    /** @return array|null RGB array [r, g, b] or null if invalid */
    public static function hexToRgb(string $hex): ?array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (!preg_match('/^[a-fA-F0-9]{6}$/', $hex)) {
            return null;
        }

        return [
            'r' => hexdec(substr($hex, 0, 2)),
            'g' => hexdec(substr($hex, 2, 2)),
            'b' => hexdec(substr($hex, 4, 2))
        ];
    }

    public static function rgbToHex(int $r, int $g, int $b): string
    {
        return sprintf(
            '#%02x%02x%02x',
            max(0, min(255, $r)),
            max(0, min(255, $g)),
            max(0, min(255, $b))
        );
    }

}