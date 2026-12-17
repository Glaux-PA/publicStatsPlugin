<?php

/**
 * @file plugins/generic/publicStats/tests/bootstrap.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @brief PHPUnit bootstrap for the plugin tests.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services {
    function usleep(int $microseconds): void
    {
    }
}

namespace APP\plugins\generic\publicStats\classes {
    function usleep(int $microseconds): void
    {
    }
}

namespace {
    $pluginRoot = dirname(__DIR__);
    $ojsRoot = getenv('OJS_ROOT') ?: dirname($pluginRoot, 3);
    $ojsAutoload = rtrim($ojsRoot, '/\\') . '/lib/pkp/lib/vendor/autoload.php';

    if (!is_file($ojsAutoload)) {
        fwrite(STDERR, "OJS autoloader not found at {$ojsAutoload}. Set OJS_ROOT to the OJS installation path.\n");
        exit(1);
    }

    $testsLoader = require __DIR__ . '/vendor/autoload.php';
    require $ojsAutoload;
    $testsLoader->unregister();
    $testsLoader->register(true);

    if (!defined('PKP_STRICT_MODE')) {
        define('PKP_STRICT_MODE', true);
    }

    if (!defined('INDEX_FILE_LOCATION')) {
        define('INDEX_FILE_LOCATION', rtrim($ojsRoot, '/\\') . '/index.php');
    }

    spl_autoload_register(static function (string $class) use ($pluginRoot): void {
        $prefix = 'APP\\plugins\\generic\\publicStats\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $file = $pluginRoot . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }, true, true);

    define('PUBLIC_STATS_PLUGIN_ROOT', $pluginRoot);
}
