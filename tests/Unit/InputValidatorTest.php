<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/InputValidatorTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class InputValidatorTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the input validation.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\InputValidator;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class InputValidatorTest extends TestCase
{
    public static function years(): array
    {
        $current = (int) date('Y');

        return [
            'null' => [null, null],
            'empty' => ['', null],
            'not a year' => ['20x4', null],
            'two digits' => ['24', null],
            'sql fragment' => ['2024 OR 1=1', null],
            'below minimum' => [(string) (PublicStatsConstants::MIN_YEAR - 1), null],
            'minimum' => [(string) PublicStatsConstants::MIN_YEAR, (string) PublicStatsConstants::MIN_YEAR],
            'current' => [(string) $current, (string) $current],
            'next year' => [(string) ($current + 1), (string) ($current + 1)],
            'two years ahead' => [(string) ($current + 2), null],
        ];
    }

    #[DataProvider('years')]
    public function testValidateYear(?string $input, ?string $expected): void
    {
        $this->assertSame($expected, InputValidator::validateYear($input));
    }

    public static function limits(): array
    {
        return [
            'absent uses default' => [null, 20],
            'empty uses default' => ['', 20],
            'numeric string' => ['15', 15],
            'integer' => [15, 15],
            'above max is clamped' => ['500', 100],
            'zero is clamped to min' => ['0', 1],
            'negative integer is clamped' => [-5, 1],
            'negative string uses default' => ['-5', 20],
            'decimal uses default' => ['2.5', 20],
            'text uses default' => ['ten', 20],
        ];
    }

    #[DataProvider('limits')]
    public function testValidateLimit(string|int|null $input, int $expected): void
    {
        $this->assertSame($expected, InputValidator::validateLimit($input));
    }

    public function testValidatePositiveIntHonoursCustomBounds(): void
    {
        $this->assertSame(7, InputValidator::validatePositiveInt(null, 7, 1, 10));
        $this->assertSame(10, InputValidator::validatePositiveInt('99', 7, 1, 10));
        $this->assertSame(3, InputValidator::validatePositiveInt('1', 7, 3, 10));
        $this->assertSame(7, InputValidator::validatePositiveInt('abc', 7, 1, 10));
    }

    public static function authorKeys(): array
    {
        return [
            'orcid' => ['orcid:0000-0002-1825-0097', true],
            'orcid with X checksum' => ['orcid:0000-0002-1694-233X', true],
            'name and email' => ['name_email:ana_garcia__anaexampleorg', true],
            'unicode name' => ['name_only:josé_núñez', true],
            'name only' => ['name_only:ana_garcia', true],
            'unknown prefix' => ['email:ana@example.org', false],
            'malformed orcid' => ['orcid:0000-0002-1825', false],
            'path traversal' => ['name_only:../../etc', false],
            'quote injection' => ["name_only:ana'--", false],
            'html' => ['name_only:<script>', false],
            'empty' => ['', false],
            'too long' => ['name_only:' . str_repeat('a', 500), false],
        ];
    }

    #[DataProvider('authorKeys')]
    public function testValidateAuthorKey(string $key, bool $valid): void
    {
        $this->assertSame($valid ? $key : null, InputValidator::validateAuthorKey($key));
    }

    public function testValidateAuthorKeyTrimsSurroundingWhitespace(): void
    {
        $this->assertSame('name_only:ana', InputValidator::validateAuthorKey("  name_only:ana \n"));
    }

    public function testSanitizeForCacheKeyIsStableAndShort(): void
    {
        $key = InputValidator::sanitizeForCacheKey('name_only:josé');

        $this->assertSame($key, InputValidator::sanitizeForCacheKey('name_only:josé'));
        $this->assertNotSame($key, InputValidator::sanitizeForCacheKey('name_only:jose'));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{20}$/', $key);
    }
}
