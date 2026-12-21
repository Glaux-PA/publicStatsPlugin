<?php

/**
 * @file plugins/generic/publicStats/classes/CachesOnce.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief Shared single-flight caching for request-time computations.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\classes;

use Illuminate\Support\Facades\Cache;

trait CachesOnce
{
    private static string $emptyValue = 'publicStats_empty';

    private static function fromCache(mixed $value): mixed
    {
        return $value === self::$emptyValue ? null : $value;
    }

    protected static function versionedKey(string $key): string
    {
        static $version = null;
        if ($version === null) {
            $xml = @simplexml_load_file(dirname(__DIR__) . '/version.xml');
            $version = $xml ? (string) $xml->release : '';
        }

        return $key . '_v' . $version;
    }

    protected function cachedOnce(string $key, int $ttl, callable $compute, ?callable $shouldCache = null): mixed
    {
        $key = self::versionedKey($key);
        $cached = Cache::get($key);
        if ($cached !== null) {
            return self::fromCache($cached);
        }

        $lockKey = $key . '_lock';

        if (Cache::add($lockKey, 1, PublicStatsConstants::CACHE_LOCK_TTL)) {
            try {
                $value = $compute();
                if ($shouldCache === null || $shouldCache($value)) {
                    Cache::put($key, $value ?? self::$emptyValue, $ttl);
                    Cache::put($key . '_stale', $value ?? self::$emptyValue, $ttl * PublicStatsConstants::CACHE_STALE_FACTOR);
                }
            } finally {
                Cache::forget($lockKey);
            }

            return $value;
        }

        $stale = Cache::get($key . '_stale');
        if ($stale !== null) {
            return self::fromCache($stale);
        }

        for ($i = 0; $i < PublicStatsConstants::CACHE_LOCK_WAIT_TRIES; $i++) {
            usleep(PublicStatsConstants::CACHE_LOCK_WAIT_DELAY);

            $cached = Cache::get($key);
            if ($cached !== null) {
                return self::fromCache($cached);
            }
        }

        return $compute();
    }
}
