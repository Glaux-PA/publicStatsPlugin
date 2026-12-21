<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/OpenAlexServiceTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class OpenAlexServiceTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the OpenAlex client.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\services\OpenAlexService;
use APP\plugins\generic\publicStats\tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

final class OpenAlexServiceTest extends TestCase
{
    private const WORK = ['id' => 'https://openalex.org/W1', 'cited_by_count' => 3];

    private static function query(Request $request): array
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $query;
    }

    private static function citingPage(int $total, int $page, array $references = []): array
    {
        $from = ($page - 1) * 200;
        $results = [];
        for ($i = $from; $i < min($total, $from + 200); $i++) {
            $results[] = ['id' => "https://openalex.org/WC{$i}", 'referenced_works' => $references];
        }

        return ['meta' => ['count' => $total], 'results' => $results];
    }

    private function fakeCitingWorks(int $total, array $references = []): void
    {
        Http::fake(fn(Request $request) => Http::response(
            self::citingPage($total, (int) self::query($request)['page'], $references)
        ));
    }

    private function recorded(): array
    {
        return array_map(fn(array $pair) => $pair[0], Http::recorded()->all());
    }

    public function testApiKeyIsSentAsBearerTokenAndEmailIsOmitted(): void
    {
        Http::fake(['*' => Http::response(self::WORK)]);

        (new OpenAlexService('editor@example.org', 'secret-key'))->getWorkByDOI('10.1234/abc');

        [$request] = $this->recorded();
        $this->assertSame(['Bearer secret-key'], $request->header('Authorization'));
        $this->assertArrayNotHasKey('mailto', self::query($request));
        $this->assertStringNotContainsString('secret-key', $request->url());
    }

    public function testEmailIsSentWhenThereIsNoApiKey(): void
    {
        Http::fake(['*' => Http::response(self::WORK)]);

        (new OpenAlexService('editor@example.org', ''))->getWorkByDOI('10.1234/abc');

        [$request] = $this->recorded();
        $this->assertFalse($request->hasHeader('Authorization'));
        $this->assertSame('editor@example.org', self::query($request)['mailto'] ?? null);
    }

    public function testNoCredentialsAreSentWhenNothingIsConfigured(): void
    {
        Http::fake(['*' => Http::response(self::WORK)]);

        (new OpenAlexService('', ''))->getWorkByDOI('10.1234/abc');

        [$request] = $this->recorded();
        $this->assertFalse($request->hasHeader('Authorization'));
        $this->assertArrayNotHasKey('mailto', self::query($request));
    }

    public function testDoiLookupIsCachedIncludingMisses(): void
    {
        Http::fake([
            'api.openalex.org/works/doi:10.1234%2Ffound?*' => Http::response(self::WORK),
            '*' => Http::response(['error' => 'Not found'], 404),
        ]);
        $service = new OpenAlexService('', 'key');

        $this->assertSame(self::WORK, $service->getWorkByDOI('10.1234/found'));
        $this->assertSame(self::WORK, $service->getWorkByDOI('10.1234/found'));
        $this->assertNull($service->getWorkByDOI('10.1234/missing'));
        $this->assertNull($service->getWorkByDOI('10.1234/missing'));
        $this->assertCount(2, $this->recorded());
    }

    public function testTemporaryFailureIsNotCachedAsAMissingDoi(): void
    {
        Http::fakeSequence()
            ->push(['error' => 'Internal error'], 500)
            ->push(['error' => 'Internal error'], 500)
            ->push(['error' => 'Internal error'], 500)
            ->push(self::WORK);
        $service = new OpenAlexService('', 'key');

        $this->assertNull($service->getWorkByDOI('10.1234/abc'));
        $this->assertSame(self::WORK, $service->getWorkByDOI('10.1234/abc'));
    }

    public function testAuthenticationFailureIsNotCachedAsAMissingDoi(): void
    {
        Http::fakeSequence()
            ->push(['error' => 'API key not found'], 401)
            ->push(self::WORK);
        $service = new OpenAlexService('', 'key');

        $this->assertNull($service->getWorkByDOI('10.1234/abc'));
        $this->assertSame(self::WORK, $service->getWorkByDOI('10.1234/abc'));
    }

    public function testUnknownDoiIsNotLoggedAsAnError(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Not found'], 404)]);

        $this->assertNull((new OpenAlexService('', 'key'))->getWorkByDOI('10.1234/missing'));
        $this->assertSame('', (string) file_get_contents($this->logFile));
    }

    public function testDoisAreLookedUpInOneBatch(): void
    {
        Http::fake(['*' => Http::response([
            'meta' => ['count' => 1],
            'results' => [['id' => 'W1', 'doi' => 'https://doi.org/10.1234/found']],
        ])]);
        $service = new OpenAlexService('', 'key');

        $service->warmWorks(['10.1234/Found', '10.1234/missing', null]);

        $this->assertSame('W1', $service->getWorkByDOI('10.1234/Found')['id']);
        $this->assertNull($service->getWorkByDOI('10.1234/missing'));
        $this->assertCount(1, $this->recorded());
        $this->assertSame('doi:10.1234/found|10.1234/missing', self::query($this->recorded()[0])['filter']);
    }

    public function testBatchMatchesWorksMergedUnderAnotherDoi(): void
    {
        Http::fake(['*' => Http::response([
            'meta' => ['count' => 1],
            'results' => [[
                'id' => 'W1',
                'doi' => 'https://doi.org/10.9999/copy',
                'locations' => [['id' => 'doi:10.1234/ours', 'landing_page_url' => 'https://doi.org/10.1234/ours']],
            ]],
        ])]);
        $service = new OpenAlexService('', 'key');

        $service->warmWorks(['10.1234/ours', '10.1234/missing']);

        $this->assertSame(['id' => 'W1', 'doi' => 'https://doi.org/10.9999/copy'], $service->getWorkByDOI('10.1234/ours'));
        $this->assertNull($service->getWorkByDOI('10.1234/missing'));
        $this->assertCount(1, $this->recorded());
    }

    public function testUnmatchedWorkInTheBatchForcesIndividualLookups(): void
    {
        Http::fake([
            '*works?filter*' => Http::response(['meta' => ['count' => 1], 'results' => [['id' => 'W9', 'doi' => 'https://doi.org/10.9999/other']]]),
            '*' => Http::response(self::WORK),
        ]);
        $service = new OpenAlexService('', 'key');

        $service->warmWorks(['10.1234/a', '10.1234/b']);

        $this->assertSame(self::WORK, $service->getWorkByDOI('10.1234/a'));
    }

    public function testFailedBatchDoesNotMarkDoisAsMissing(): void
    {
        Http::fake([
            '*works?filter*' => Http::response(['error' => 'Bad request'], 400),
            '*' => Http::response(self::WORK),
        ]);
        $service = new OpenAlexService('', 'key');

        $service->warmWorks(['10.1234/a', '10.1234/b']);

        $this->assertSame(self::WORK, $service->getWorkByDOI('10.1234/a'));
    }

    public function testBlankDoiNeverReachesTheApi(): void
    {
        $this->assertNull((new OpenAlexService('', 'key'))->getWorkByDOI(" \r\n\x00 "));
        $this->assertCount(0, $this->recorded());
    }

    public function testLineBreaksInsideTheDoiAreRemoved(): void
    {
        Http::fake(['*' => Http::response(self::WORK)]);

        (new OpenAlexService('', 'key'))->getWorkByDOI("10.1234/a\r\nX-Injected: yes");

        [$request] = $this->recorded();
        $this->assertStringEndsWith('/works/doi:10.1234%2FaX-Injected%3A+yes', parse_url($request->url(), PHP_URL_PATH));
        $this->assertSame('id,cited_by_count,counts_by_year,topics,open_access', self::query($request)['select']);
    }

    public static function citingTotals(): array
    {
        return [
            'no citations' => [0, 1, 0],
            'one partial page' => [150, 1, 150],
            'exactly one page' => [200, 1, 200],
            'one over a page' => [201, 2, 201],
            'exactly two pages' => [400, 2, 400],
            'capped at five pages' => [5000, 5, 1000],
        ];
    }

    #[DataProvider('citingTotals')]
    public function testCitingWorksUsePagePaginationAndStopAtTheLastPage(int $total, int $expectedRequests, int $expectedResults): void
    {
        $this->fakeCitingWorks($total);

        $results = (new OpenAlexService('', 'key'))->getCitingWorks('https://openalex.org/W9');

        $requests = $this->recorded();
        $this->assertCount($expectedResults, $results);
        $this->assertSame(range(1, $expectedRequests), array_map(fn($r) => (int) self::query($r)['page'], $requests));
        foreach ($requests as $request) {
            $this->assertArrayNotHasKey('cursor', self::query($request));
            $this->assertSame('cites:https://openalex.org/W9', self::query($request)['filter']);
        }
    }

    public function testMissingMetadataKeepsPagingUntilAShortPage(): void
    {
        Http::fake(function (Request $request) {
            $page = self::citingPage(450, (int) self::query($request)['page']);
            unset($page['meta']);

            return Http::response($page);
        });

        $this->assertCount(450, (new OpenAlexService('', 'key'))->getCitingWorks('https://openalex.org/W9'));
        $this->assertCount(3, $this->recorded());
    }

    public function testFailedCitingLookupReturnsNullAndIsRetriedLater(): void
    {
        Http::fakeSequence()
            ->push(self::citingPage(300, 1))
            ->push(['error' => 'Internal error'], 500)
            ->push(['error' => 'Internal error'], 500)
            ->push(['error' => 'Internal error'], 500)
            ->push(self::citingPage(300, 1))
            ->push(self::citingPage(300, 2));
        $service = new OpenAlexService('', 'key');

        $this->assertNull($service->getCitingWorks('https://openalex.org/W9'));
        $this->assertCount(300, $service->getCitingWorks('https://openalex.org/W9'));
        $this->assertCount(6, $this->recorded());
    }

    public function testAuthenticationErrorIsNotRetriedAndPointsToTheSettings(): void
    {
        Http::fake(['*' => Http::response(['error' => 'API key not found'], 401)]);

        $this->assertNull((new OpenAlexService('', 'wrong-key'))->getCitingWorks('https://openalex.org/W9'));

        $this->assertCount(1, $this->recorded());
        $this->assertStringContainsString('HTTP 401: API key not found', $this->loggedOutput());
        $this->assertStringContainsString('check the OpenAlex API key in the plugin settings', $this->loggedOutput());
        $this->assertStringNotContainsString('wrong-key', $this->loggedOutput());
    }

    public function testNonJsonClientErrorIsHandled(): void
    {
        Http::fake(['*' => Http::response('<html>Bad request</html>', 400)]);

        $this->assertNull((new OpenAlexService('', ''))->getWorkByDOI('10.1234/abc'));
        $this->assertCount(1, $this->recorded());
        $this->assertStringContainsString('non-retryable HTTP 400', $this->loggedOutput());
        $this->assertStringNotContainsString('check the OpenAlex API key', $this->loggedOutput());
    }

    public function testRateLimitIsRetriedThreeTimes(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Rate limit exceeded'], 429)]);

        $this->assertNull((new OpenAlexService('', 'key'))->getWorkByDOI('10.1234/abc'));
        $this->assertCount(3, $this->recorded());
    }

    public function testNetworkErrorIsRetriedThreeTimes(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            throw new ConnectionException('Connection timed out');
        });

        $this->assertNull((new OpenAlexService('', 'key'))->getWorkByDOI('10.1234/abc'));
        $this->assertSame(3, $attempts);
        $this->assertStringContainsString('failed after 3 attempts', $this->loggedOutput());
    }

    public function testBatchWarmupSplitsCitationsPerWorkAndCachesThem(): void
    {
        Http::fake(function (Request $request) {
            $page = (int) self::query($request)['page'];
            $references = $page === 1
                ? ['https://openalex.org/W1']
                : ['https://openalex.org/W1', 'https://openalex.org/W2'];

            return Http::response(self::citingPage(450, $page, $references));
        });
        $service = new OpenAlexService('', 'key');

        $service->warmCitingWorks(['https://openalex.org/W1', 'https://openalex.org/W2', 'https://openalex.org/W3']);

        $requests = $this->recorded();
        $this->assertCount(3, $requests);
        $this->assertSame('cites:W1|W2|W3', self::query($requests[0])['filter']);

        $this->resetHttp();
        Http::fake(fn() => Http::response(self::citingPage(0, 1)));
        $this->assertCount(450, $service->getCitingWorks('https://openalex.org/W1'));
        $this->assertCount(250, $service->getCitingWorks('https://openalex.org/W2'));
        $this->assertSame([], $service->getCitingWorks('https://openalex.org/W3'));
        $this->assertCount(0, $this->recorded());
    }

    public function testBatchWarmupDoesNotCacheTruncatedResults(): void
    {
        $this->fakeCitingWorks(999999, ['https://openalex.org/W1']);
        $service = new OpenAlexService('', 'key');

        $service->warmCitingWorks(['https://openalex.org/W1']);
        $this->assertCount(25, $this->recorded());

        $this->resetHttp();
        $this->fakeCitingWorks(10);
        $this->assertCount(10, $service->getCitingWorks('https://openalex.org/W1'));
    }

    public function testBatchWarmupSkipsWorksAlreadyCached(): void
    {
        $this->fakeCitingWorks(5);
        $service = new OpenAlexService('', 'key');
        $service->getCitingWorks('https://openalex.org/W1');

        $this->resetHttp();
        $this->fakeCitingWorks(0);
        $service->warmCitingWorks(['https://openalex.org/W1', 'https://openalex.org/W2']);

        $requests = $this->recorded();
        $this->assertCount(1, $requests);
        $this->assertSame('cites:W2', self::query($requests[0])['filter']);
    }

    public function testForgottenWorksAreFetchedAgain(): void
    {
        Http::fake(fn(Request $request) => Http::response(
            str_contains($request->url(), '/works/doi:') ? self::WORK : self::citingPage(3, 1)
        ));
        $service = new OpenAlexService('', 'key');
        $service->getWorkByDOI('10.1234/found');
        $service->getCitingWorks(self::WORK['id']);

        $service->forgetWorks(['10.1234/found']);
        $service->getWorkByDOI('10.1234/found');
        $service->getCitingWorks(self::WORK['id']);

        $this->assertCount(4, $this->recorded());
    }
}
