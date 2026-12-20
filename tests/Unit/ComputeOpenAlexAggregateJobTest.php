<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/ComputeOpenAlexAggregateJobTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ComputeOpenAlexAggregateJobTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the dispatch lock of the chunked OpenAlex job.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\jobs\ComputeOpenAlexAggregateJob;
use APP\plugins\generic\publicStats\services\EnrichedStatsService;
use APP\plugins\generic\publicStats\services\OpenAlexService;
use APP\plugins\generic\publicStats\tests\TestCase;
use Illuminate\Container\Container;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PKP\core\Registry;
use PKP\plugins\Plugin;

final class ComputeOpenAlexAggregateJobTest extends TestCase
{
    private const CONTEXT_ID = 7;

    private const TYPE = ComputeOpenAlexAggregateJob::TYPE_TOP_CITED;

    private array $dispatched = [];

    protected function setUp(): void
    {
        parent::setUp();

        $config = [
            'general' => ['installed' => true],
            'queues' => ['default_connection' => 'sync', 'default_queue' => 'queue'],
        ];
        Registry::set('configData', $config);

        $plugin = $this->createMock(Plugin::class);
        $plugin->method('getSetting')->willReturnMap([
            [self::CONTEXT_ID, 'openAlexEmail', 'journal@example.org'],
            [self::CONTEXT_ID, 'openAlexApiKey', 'test-key'],
        ]);
        $plugins = &Registry::get('plugins', true, []);
        $plugins['generic']['publicstatsplugin'] = $plugin;

        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->method('dispatch')->willReturnCallback(function ($job) {
            $this->dispatched[] = $job;
            return null;
        });
        Container::getInstance()->instance(Dispatcher::class, $dispatcher);
    }

    protected function tearDown(): void
    {
        $plugins = &Registry::get('plugins', true, []);
        unset($plugins['generic']['publicstatsplugin']);
        Registry::delete('configData');

        parent::tearDown();
    }

    public function testLockIsKeptWhileTheChainContinues(): void
    {
        $this->bindChunk(fn(int $contextId, array $state) => [
            'processed' => 10,
            'total' => 30,
            'accumulator' => [],
            'is_complete' => false,
        ]);

        $this->makeJob()->handle();

        $this->assertTrue(Cache::has($this->lockKey()));
        $this->assertCount(1, $this->dispatched);
        $this->assertFalse((new OpenAlexService('a@b.c', 'k'))->dispatchChunkJob(self::TYPE, self::CONTEXT_ID));
        $this->assertCount(1, $this->dispatched);
    }

    public function testLockIsReleasedWhenTheChainEnds(): void
    {
        $this->bindChunk(fn(int $contextId, array $state) => [
            'processed' => 30,
            'total' => 30,
            'accumulator' => ['articles' => []],
            'is_complete' => true,
        ]);

        $this->makeJob()->handle();

        $this->assertFalse(Cache::has($this->lockKey()));
        $this->assertSame([], $this->dispatched);
        $this->assertSame(
            ['articles' => []],
            (new OpenAlexService('a@b.c', 'k'))->getResult(self::TYPE, self::CONTEXT_ID)['data']
        );
    }

    public function testLockIsKeptUntilTheRetryWhenAChunkFails(): void
    {
        $this->bindChunk(function (int $contextId, array $state): array {
            throw new \RuntimeException('OpenAlex down');
        });

        try {
            $this->makeJob()->handle();
            $this->fail('The exception should reach the queue so the job is retried.');
        } catch (\RuntimeException $e) {
            $this->assertSame('OpenAlex down', $e->getMessage());
        }

        $this->assertTrue(Cache::has($this->lockKey()));
        $this->assertSame([], $this->dispatched);
    }

    public function testNextChunkIsDelayedSoOneRequestDoesNotRunTheWholeChain(): void
    {
        $this->bindChunk(fn(int $contextId, array $state) => [
            'processed' => 10,
            'total' => 30,
            'accumulator' => [],
            'is_complete' => false,
        ]);

        $this->makeJob()->handle();

        $this->assertSame(PublicStatsConstants::JOB_CHUNK_DELAY, $this->dispatched[0]->delay);
    }

    public function testFinalFailureBlocksNewDispatchesDuringTheCooldown(): void
    {
        Cache::put($this->lockKey(), 1, 60);

        $this->makeJob()->failed(new \RuntimeException('OpenAlex down'));

        $this->assertFalse(Cache::has($this->lockKey()));
        $this->assertFalse((new OpenAlexService('a@b.c', 'k'))->dispatchChunkJob(self::TYPE, self::CONTEXT_ID));
        $this->assertSame([], $this->dispatched);
    }

    public function testOpenAlexOutageDoesNotAdvanceNorReplaceTheStoredResult(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Down'], 503)]);
        $reader = new OpenAlexService('a@b.c', 'k');
        $reader->putResult(self::TYPE, self::CONTEXT_ID, ['articles' => ['good']]);

        $this->bindChunk(function (int $contextId, array $state): array {
            $service = Container::getInstance()->get(OpenAlexService::class);
            foreach (['10.1/a', '10.1/b', '10.1/c', '10.1/d', '10.1/e'] as $doi) {
                $service->getWorkByDOI($doi);
            }
            return ['processed' => 5, 'total' => 5, 'accumulator' => ['articles' => []], 'is_complete' => true];
        });

        try {
            $this->makeJob()->handle();
            $this->fail('The outage should reach the queue so the job is retried.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('OpenAlex unavailable', $e->getMessage());
        }

        $this->assertSame(0, $reader->getChunkedState(self::TYPE, self::CONTEXT_ID)['processed']);
        $this->assertSame(['articles' => ['good']], $reader->getResult(self::TYPE, self::CONTEXT_ID)['data']);
        $this->assertCount(9, Http::recorded());
    }

    private function bindChunk(callable $chunk): void
    {
        $enriched = $this->createMock(EnrichedStatsService::class);
        $enriched->method('getTopCitedArticlesChunk')->willReturnCallback($chunk);
        Container::getInstance()->instance(EnrichedStatsService::class, $enriched);
    }

    private function makeJob(): ComputeOpenAlexAggregateJob
    {
        $class = new \ReflectionClass(ComputeOpenAlexAggregateJob::class);
        $job = $class->newInstanceWithoutConstructor();
        $class->getProperty('contextId')->setValue($job, self::CONTEXT_ID);
        $class->getProperty('type')->setValue($job, self::TYPE);

        return $job;
    }

    private function lockKey(): string
    {
        return OpenAlexService::lockKeyFor(self::TYPE, self::CONTEXT_ID);
    }
}
