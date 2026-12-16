<?php

/**
 * @file plugins/generic/publicStats/tests/TestCase.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class TestCase
 * @ingroup plugins_generic_publicStats
 *
 * @brief Base test case with an in-memory cache and HTTP client.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected string $logFile;

    private ?Container $previousContainer = null;

    private string|false $previousErrorLog = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();

        $app = new Container();
        Container::setInstance($app);
        $app->instance('cache', new Repository(new ArrayStore()));

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);
        $this->resetHttp();

        $this->logFile = tempnam(sys_get_temp_dir(), 'publicstats_test_');
        $this->previousErrorLog = ini_set('error_log', $this->logFile);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Container::setInstance($this->previousContainer);

        if ($this->previousErrorLog !== false) {
            ini_set('error_log', $this->previousErrorLog);
        }

        if (is_file($this->logFile)) {
            unlink($this->logFile);
        }

        parent::tearDown();
    }

    protected function resetHttp(): void
    {
        Container::getInstance()->instance(Factory::class, (new Factory())->preventStrayRequests());
        Facade::clearResolvedInstance(Factory::class);
    }

    protected function loggedOutput(): string
    {
        return (string) file_get_contents($this->logFile);
    }

    protected static function pluginPath(string $relative = ''): string
    {
        return PUBLIC_STATS_PLUGIN_ROOT . ($relative === '' ? '' : '/' . ltrim($relative, '/'));
    }
}
