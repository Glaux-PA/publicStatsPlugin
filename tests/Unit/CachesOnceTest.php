<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/CachesOnceTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class CachesOnceTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the single-flight cache.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\CachesOnce;
use APP\plugins\generic\publicStats\tests\TestCase;
use Illuminate\Support\Facades\Cache;

final class CachesOnceTest extends TestCase
{
    private object $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new class {
            use CachesOnce;

            public function run(string $key, callable $compute, ?callable $shouldCache = null): mixed
            {
                return $this->cachedOnce($key, 60, $compute, $shouldCache);
            }
        };
    }

    public function testComputesOnceAndServesFromCache(): void
    {
        $calls = 0;
        $compute = function () use (&$calls): array {
            $calls++;
            return ['total' => 42];
        };

        $this->assertSame(['total' => 42], $this->subject->run('stats', $compute));
        $this->assertSame(['total' => 42], $this->subject->run('stats', $compute));
        $this->assertSame(1, $calls);
    }

    public function testLockIsReleasedAfterComputing(): void
    {
        $this->subject->run('stats', fn() => 'value');

        $this->assertNull(Cache::get('stats_lock'));
    }

    public function testRejectedValuesAreReturnedButNotCached(): void
    {
        $calls = 0;
        $compute = function () use (&$calls): array {
            $calls++;
            return ['is_computing' => true];
        };
        $onlyFinished = fn(array $value): bool => empty($value['is_computing']);

        $this->assertSame(['is_computing' => true], $this->subject->run('stats', $compute, $onlyFinished));
        $this->subject->run('stats', $compute, $onlyFinished);

        $this->assertSame(2, $calls);
        $this->assertNull(Cache::get('stats'));
    }

    public function testComputesWithoutCachingWhenAnotherRequestHoldsTheLock(): void
    {
        Cache::put('stats_lock', 1, 60);

        $this->assertSame('fresh', $this->subject->run('stats', fn() => 'fresh'));
        $this->assertNull(Cache::get('stats'));
        $this->assertSame(1, Cache::get('stats_lock'));
    }

    public function testServesTheStaleCopyWhileAnotherRequestRecomputes(): void
    {
        $this->subject->run('stats', fn() => 'old');
        Cache::forget('stats');
        Cache::put('stats_lock', 1, 60);

        $this->assertSame('old', $this->subject->run('stats', fn() => $this->fail('Must not recompute')));
    }

    public function testLockIsReleasedWhenComputationFails(): void
    {
        try {
            $this->subject->run('stats', fn() => throw new \RuntimeException('database down'));
            $this->fail('The exception should propagate');
        } catch (\RuntimeException $e) {
            $this->assertSame('database down', $e->getMessage());
        }

        $this->assertNull(Cache::get('stats_lock'));
        $this->assertSame('recovered', $this->subject->run('stats', fn() => 'recovered'));
    }
}
