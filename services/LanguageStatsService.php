<?php

/**
 * @file plugins/generic/publicStats/services/LanguageStatsService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class LanguageStatsService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Service for language distribution statistics of published articles.
 *
 * Counts published articles by language. An article available in multiple
 * locales is counted once per language (normalised: es_ES and es_MX both
 * collapse to es). Language names are returned in the current UI locale.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;
use PKP\submission\PKPSubmission;

class LanguageStatsService
{
    /**
     * Get article counts grouped by language.
     *
     * Determines languages from publication_galleys. An article with galleys
     * in two locales is counted in both language categories.
     *
     * @param int $contextId
     * @param int|null $issueId Null = all published issues
     * @return array [['code' => 'es', 'name' => 'Español', 'count' => 42], ...]
     */
    public function getLanguageStats(int $contextId, ?int $issueId = null): array
    {
        $query = DB::table('publications as p')
            ->join('publication_galleys as pg', function ($join) {
                $join->on('pg.publication_id', '=', 'p.publication_id')
                    ->whereNotNull('pg.locale')
                    ->where('pg.locale', '!=', '');
            })
            ->join('submissions as s', function ($join) use ($contextId) {
                $join->on('s.submission_id', '=', 'p.submission_id')
                    ->where('s.context_id', '=', $contextId)
                    ->where('s.status', '=', PKPSubmission::STATUS_PUBLISHED);
            })
            ->where('p.status', '=', PKPSubmission::STATUS_PUBLISHED)
            ->distinct()
            ->select('p.submission_id', 'pg.locale');

        if ($issueId !== null) {
            $query->join('publication_settings as ps_issue', function ($join) use ($issueId) {
                $join->on('ps_issue.publication_id', '=', 'p.publication_id')
                    ->where('ps_issue.setting_name', '=', 'issueId')
                    ->where('ps_issue.locale', '=', '')
                    ->where('ps_issue.setting_value', '=', (string) $issueId);
            });
        }

        return $this->countByLanguage($query->get());
    }

    private function countByLanguage(iterable $rows): array
    {
        $uiLocale = Locale::getLocale();

        // Normalize locale variants to primary language (es_ES + es_MX => es).
        $merged = [];
        foreach ($rows as $row) {
            $langCode = \Locale::getPrimaryLanguage($row->locale) ?: $row->locale;
            if (!isset($merged[$langCode])) {
                $displayName = \Locale::getDisplayLanguage($row->locale, $uiLocale);
                $name = $displayName
                    ? mb_strtoupper(mb_substr($displayName, 0, 1)) . mb_substr($displayName, 1)
                    : $langCode;
                $merged[$langCode] = ['code' => $langCode, 'name' => $name, 'articles' => []];
            }
            $merged[$langCode]['articles'][(int) $row->submission_id] = true;
        }

        $result = array_map(
            fn($language) => ['code' => $language['code'], 'name' => $language['name'], 'count' => count($language['articles'])],
            array_values($merged)
        );
        usort($result, fn($a, $b) => [$b['count'], $a['code']] <=> [$a['count'], $b['code']]);

        return $result;
    }

    /**
     * Get article counts per language grouped by year of publication.
     *
     * Determines languages from publication_galleys. Articles with galleys in
     * multiple locales are counted in each. Articles not assigned to a
     * published issue are excluded (no reliable publish date).
     *
     * @param int $contextId
     * @return array { labels: string[], series: [{code, name, data: int[]}] }
     */
    public function getLanguageTrends(int $contextId): array
    {
        // MySQL: YEAR() + CAST AS UNSIGNED. PostgreSQL: EXTRACT + CAST AS INTEGER.
        $driver = DB::connection()->getDriverName();
        $isPgsql = $driver === 'pgsql';
        $yearExpr  = $isPgsql
            ? 'EXTRACT(YEAR FROM i.date_published)::integer'
            : 'YEAR(i.date_published)';
        $issueCast = $isPgsql
            ? 'CAST(ps_issue.setting_value AS INTEGER)'
            : 'CAST(ps_issue.setting_value AS UNSIGNED)';

        $rows = DB::table('publications as p')
            ->join('publication_galleys as pg', function ($join) {
                $join->on('pg.publication_id', '=', 'p.publication_id')
                    ->whereNotNull('pg.locale')
                    ->where('pg.locale', '!=', '');
            })
            ->join('submissions as s', function ($join) use ($contextId) {
                $join->on('s.submission_id', '=', 'p.submission_id')
                    ->where('s.context_id', '=', $contextId)
                    ->where('s.status', '=', PKPSubmission::STATUS_PUBLISHED);
            })
            ->join('publication_settings as ps_issue', function ($join) {
                $join->on('ps_issue.publication_id', '=', 'p.publication_id')
                    ->where('ps_issue.setting_name', '=', 'issueId')
                    ->where('ps_issue.locale', '=', '');
            })
            ->join('issues as i', function ($join) use ($issueCast) {
                $join->on('i.issue_id', '=', DB::raw($issueCast))
                    ->where('i.published', '=', 1);
            })
            ->where('p.status', '=', PKPSubmission::STATUS_PUBLISHED)
            ->whereNotNull('i.date_published')
            ->select(
                'p.submission_id',
                'pg.locale',
                DB::raw("{$yearExpr} as pub_year")
            )
            ->distinct()
            ->get();

        return $this->buildTrends($rows->all());
    }

    private function buildTrends(array $rows): array
    {
        if (empty($rows)) {
            return ['labels' => [], 'series' => []];
        }

        $uiLocale = Locale::getLocale();
        $yearLangArticles = [];
        $langNames = [];

        foreach ($rows as $row) {
            $langCode = \Locale::getPrimaryLanguage($row->locale) ?: $row->locale;
            $year = (string)$row->pub_year;

            $yearLangArticles[$year][$langCode][(int) $row->submission_id] = true;

            if (!isset($langNames[$langCode])) {
                $displayName = \Locale::getDisplayLanguage($row->locale, $uiLocale);
                $langNames[$langCode] = $displayName
                    ? mb_strtoupper(mb_substr($displayName, 0, 1)) . mb_substr($displayName, 1)
                    : $langCode;
            }
        }

        $yearLangMap = array_map(fn($languages) => array_map('count', $languages), $yearLangArticles);
        $allYears = array_keys($yearLangMap);
        sort($allYears);

        $langTotals = [];
        foreach ($yearLangMap as $yearData) {
            foreach ($yearData as $code => $count) {
                $langTotals[$code] = ($langTotals[$code] ?? 0) + $count;
            }
        }
        arsort($langTotals);
        $orderedCodes = array_keys($langTotals);

        $series = [];
        foreach ($orderedCodes as $code) {
            $data = [];
            foreach ($allYears as $year) {
                $data[] = $yearLangMap[$year][$code] ?? 0;
            }
            $series[] = [
                'code' => $code,
                'name' => $langNames[$code] ?? $code,
                'data' => $data,
            ];
        }

        return ['labels' => $allYears, 'series' => $series];
    }

    /**
     * Get published issues ordered by date desc for the filter dropdown.
     *
     * @param int $contextId
     * @return array [['id' => 5, 'label' => 'Vol. 12 No. 2 (2024)'], ...]
     */
    public function isPublishedIssue(int $contextId, int $issueId): bool
    {
        return DB::table('issues')
            ->where('issue_id', $issueId)
            ->where('journal_id', $contextId)
            ->where('published', 1)
            ->exists();
    }

    public function getPublishedIssues(int $contextId): array
    {
        $rows = DB::table('issues')
            ->where('journal_id', '=', $contextId)
            ->where('published', '=', 1)
            ->orderByDesc('date_published')
            ->select('issue_id', 'volume', 'number', 'year', 'show_volume', 'show_number', 'show_year', 'show_title')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[] = ['id' => $row->issue_id, 'label' => $this->buildIssueLabel($row)];
        }

        return $result;
    }

    private function buildIssueLabel(object $issue): string
    {
        $parts = [];
        if ($issue->show_volume && $issue->volume) {
            $parts[] = __('issue.vol') . ' ' . $issue->volume;
        }
        if ($issue->show_number && $issue->number) {
            $parts[] = __('issue.no') . ' ' . $issue->number;
        }
        if ($issue->show_year && $issue->year) {
            $parts[] = '(' . $issue->year . ')';
        }
        if (!empty($parts)) {
            return implode(' ', $parts);
        }

        // Fallback: use the issue title from settings.
        $title = DB::table('issue_settings')
            ->where('issue_id', '=', $issue->issue_id)
            ->where('setting_name', '=', 'title')
            ->value('setting_value');

        return $title ?: '#' . $issue->issue_id;
    }
}
