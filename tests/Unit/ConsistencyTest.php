<?php

/**
 * @file plugins/generic/publicStats/tests/Unit/ConsistencyTest.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ConsistencyTest
 * @ingroup plugins_generic_publicStats
 *
 * @brief Tests for the consistency of translations, sections and defaults.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\tests\Unit;

use APP\plugins\generic\publicStats\classes\ColorHelper;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\tests\TestCase;
use Gettext\Loader\PoLoader;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConsistencyTest extends TestCase
{
    private const PREFIX = 'plugins.generic.publicStats.';

    private static function translations(string $file): array
    {
        $result = [];
        foreach ((new PoLoader())->loadFile($file) as $translation) {
            if (str_starts_with($translation->getOriginal(), self::PREFIX)) {
                $result[$translation->getOriginal()] = (string) $translation->getTranslation();
            }
        }

        return $result;
    }

    private static function englishKeys(): array
    {
        return array_keys(self::translations(self::pluginPath('locale/en/locale.po')));
    }

    private static function pageTemplates(): array
    {
        return array_merge([self::pluginPath('templates/publicStats.tpl')], glob(self::pluginPath('templates/sections/*.tpl')));
    }

    private static function pageTemplate(): string
    {
        return implode("\n", array_map('file_get_contents', self::pageTemplates()));
    }

    public static function localeFiles(): array
    {
        $files = [];
        foreach (glob(self::pluginPath('locale/*/locale.po')) as $file) {
            $files[basename(dirname($file))] = [$file];
        }

        return $files;
    }

    #[DataProvider('localeFiles')]
    public function testLocaleHasTheSameKeysAsEnglish(string $file): void
    {
        $keys = array_keys(self::translations($file));
        $english = self::englishKeys();

        $this->assertSame([], array_values(array_diff($english, $keys)), 'Missing translations');
        $this->assertSame([], array_values(array_diff($keys, $english)), 'Keys not present in English');
    }

    #[DataProvider('localeFiles')]
    public function testLocaleHasNoEmptyOrDuplicatedEntries(string $file): void
    {
        $empty = array_keys(array_filter(self::translations($file), fn(string $value) => trim($value) === ''));
        $this->assertSame([], $empty, 'Empty translations');

        preg_match_all('/^msgid "(.+)"\r?$/m', (string) file_get_contents($file), $matches);
        $duplicates = array_keys(array_filter(array_count_values($matches[1]), fn(int $count) => $count > 1));
        $this->assertSame([], $duplicates, 'Duplicated msgid');
    }

    public function testEveryKeyUsedByThePluginIsTranslated(): void
    {
        $used = [];
        $sources = array_merge(glob(self::pluginPath('templates/*.tpl')), glob(self::pluginPath('templates/sections/*.tpl')));
        foreach (['', 'classes', 'controllers', 'controllers/traits', 'services', 'helpers', 'jobs'] as $directory) {
            $sources = array_merge($sources, glob(self::pluginPath(trim($directory . '/*.php', '/'))));
        }
        foreach ($sources as $source) {
            preg_match_all('/[\'"](' . preg_quote(self::PREFIX, '/') . '[A-Za-z0-9_.]+)[\'"]/', (string) file_get_contents($source), $matches);
            $used = array_merge($used, $matches[1]);
        }
        $used = array_unique(array_merge($used, PublicStatsConstants::SECTION_GROUPS, ...array_values(PublicStatsConstants::SUBSECTIONS)));

        $this->assertNotEmpty($used);
        $this->assertSame([], array_values(array_diff($used, self::englishKeys())), 'Keys without an English translation');
    }

    public function testSubsectionCatalogueIsCoherent(): void
    {
        $this->assertSame(array_keys(PublicStatsConstants::SECTION_GROUPS), array_keys(PublicStatsConstants::SUBSECTIONS));

        $ids = array_merge(...array_values(array_map('array_keys', PublicStatsConstants::SUBSECTIONS)));
        $this->assertSame($ids, array_values(array_unique($ids)), 'Subsection ids must be unique across groups');
        $this->assertSame([], array_values(array_diff(PublicStatsConstants::OPT_IN_SUBSECTIONS, $ids)), 'Opt-in ids must exist');
    }

    public function testEverySubsectionHasAContentSectionInTheTemplate(): void
    {
        $template = self::pageTemplate();
        $ids = array_merge(...array_values(array_map('array_keys', PublicStatsConstants::SUBSECTIONS)));

        $missing = array_values(array_filter($ids, fn(string $id) => !str_contains($template, 'id="' . $id . '"')));
        $this->assertSame([], $missing);
    }

    public function testEveryIncludedSectionTemplateExists(): void
    {
        preg_match_all('/\$sectionTemplates\.(\w+)/', (string) file_get_contents(self::pluginPath('templates/publicStats.tpl')), $included);
        preg_match("/foreach \(\[([^\]]+)\] as \\\$name\)/", (string) file_get_contents(self::pluginPath('controllers/PublicStatisticsHandler.php')), $assigned);
        $assigned = array_map(fn(string $name) => trim($name, " '"), explode(',', $assigned[1] ?? ''));

        $this->assertNotEmpty($included[1]);
        $this->assertSame($assigned, $included[1]);
        foreach ($included[1] as $name) {
            $this->assertFileExists(self::pluginPath("templates/sections/{$name}.tpl"));
        }
    }

    public function testDefaultColorIsTheSameEverywhere(): void
    {
        $defaults = ColorHelper::getDefaultVariants();
        $this->assertSame(ColorHelper::DEFAULT_COLOR, $defaults['primary']);

        $css = (string) file_get_contents(self::pluginPath('templates/styles/styles.css'));
        $template = (string) file_get_contents(self::pluginPath('templates/publicStats.tpl'));
        $variables = ['primary' => '--ps-primary', 'light' => '--ps-primary-light', 'dark' => '--ps-primary-dark', 'darker' => '--ps-primary-darker', 'rgb' => '--ps-primary-rgb'];

        foreach ($variables as $variant => $variable) {
            $this->assertStringContainsString("{$variable}: {$defaults[$variant]};", $css, "styles.css default for {$variable}");
            $this->assertMatchesRegularExpression(
                '/' . preg_quote($variable, '/') . ": \\{\\\$[A-Za-z]+\\|default:'" . preg_quote($defaults[$variant], '/') . "'\\}/",
                $template,
                "publicStats.tpl default for {$variable}"
            );
        }
    }

    public function testCurrentVersionHasAChangelogEntry(): void
    {
        $version = simplexml_load_file(self::pluginPath('version.xml'));
        $release = (string) $version->release;

        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+\.\d+$/', $release);
        $this->assertMatchesRegularExpression(
            '/^## ' . preg_quote($release, '/') . ' - \\d{4}-\\d{2}-\\d{2}\\R/m',
            (string) file_get_contents(self::pluginPath('CHANGELOG.md'))
        );
    }

    public function testCacheCountersAlwaysExpire(): void
    {
        foreach (['', 'classes', 'controllers', 'controllers/traits', 'services', 'helpers', 'jobs'] as $directory) {
            foreach (glob(self::pluginPath(trim($directory . '/*.php', '/'))) as $file) {
                $this->assertDoesNotMatchRegularExpression('/Cache::(?:increment|decrement|forever)\(/', (string) file_get_contents($file), basename($file));
            }
        }
    }

    public function testThePageHasNoInlineHandlersOrStyles(): void
    {
        $files = array_merge(
            self::pageTemplates(),
            glob(self::pluginPath('templates/js/*.js'))
        );
        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/<[a-z][^>]*\s(?:on[a-z]+|style)\s*=\s*["\']/i', (string) file_get_contents($file), basename($file));
        }
    }

    public function testEveryActionOfTheTemplateExists(): void
    {
        $template = self::pageTemplate();
        $script = (string) file_get_contents(self::pluginPath('templates/js/statistics.js'));
        $actions = substr($script, (int) strpos($script, 'const Actions'));

        preg_match_all('/data-action="(\w+)"/', $template, $matches);
        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $action) {
            $this->assertMatchesRegularExpression('/^    ' . $action . '\(/m', $actions);
        }

        preg_match_all('/data-reset-zoom="(\w+)"/', $template, $matches);
        foreach ($matches[1] as $canvas) {
            $this->assertStringContainsString('<canvas id="' . $canvas . '"', $template);
        }
    }

    public static function mapTileUrls(): array
    {
        return [
            'default' => [PublicStatsConstants::DEFAULT_MAP_TILE_URL, true],
            'subdomains, retina and key' => ['https://{s}.example.org/{z}/{x}/{y}{r}.png?key=a1-B2', true],
            'without y' => ['https://example.org/{z}/{x}.png', false],
            'unknown placeholder' => ['https://example.org/{z}/{x}/{y}.{ext}', false],
            'javascript' => ['javascript:alert(1)//{z}{x}{y}', false],
            'quotes' => ['https://example.org/{z}/{x}/{y}.png"onerror="x', false],
            'spaces' => ['https://example.org/{z}/{x}/ {y}.png', false],
        ];
    }

    #[DataProvider('mapTileUrls')]
    public function testMapTileUrlPattern(string $url, bool $valid): void
    {
        $this->assertSame($valid, preg_match(PublicStatsConstants::MAP_TILE_URL_PATTERN, $url) === 1);
    }
}
