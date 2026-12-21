<?php

/**
 * @file plugins/generic/publicStats/services/BaseStatsService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class BaseStatsService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Abstract base class for statistics services.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use Carbon\Carbon;
use APP\core\Application;
use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\classes\CachesOnce;

abstract class BaseStatsService
{
    use CachesOnce;

    protected function getDateRange(?string $dateStart = null, ?string $dateEnd = null): array
    {
        return [
            'start' => $dateStart ?? (PublicStatsConstants::MIN_YEAR . '0101'),
            'end' => $dateEnd ?? date('Ymd', strtotime('yesterday'))
        ];
    }

    public function firstYear(int $contextId): int
    {
        return $this->cachedOnce(
            "first_year_{$contextId}",
            PublicStatsConstants::CACHE_TTL_INTERNAL * 24,
            function () use ($contextId) {
                $dates = array_filter([
                    DB::table('submissions')->where('context_id', $contextId)->where('submission_progress', '')->min('date_submitted'),
                    DB::table('metrics_context')->where('context_id', $contextId)->min('date'),
                ]);
                $currentYear = (int) date('Y');
                $year = $dates ? (int) substr((string) min($dates), 0, 4) : $currentYear;

                return max(PublicStatsConstants::MIN_YEAR, min($year, $currentYear));
            }
        );
    }

    public function yearRange(int $contextId, ?string $year): array
    {
        $yesterday = date('Ymd', strtotime('yesterday'));

        return [
            'start' => ($year ?? $this->firstYear($contextId)) . '0101',
            'end' => $year ? min($year . '1231', max($year . '0101', $yesterday)) : $yesterday,
        ];
    }

    protected function monthLabel(int $timestamp): string
    {
        return Carbon::createFromTimestamp($timestamp)->locale(Locale::getLocale())->isoFormat('MMM YYYY');
    }

    protected function resolveTitles(array $submissionIds): array
    {
        $submissionIds = array_values(array_unique(array_filter(array_map('intval', $submissionIds))));
        if (empty($submissionIds)) {
            return [];
        }

        $request = Application::get()->getRequest();
        $precedence = [
            Locale::getLocale(),
            null,
            $request?->getContext()?->getPrimaryLocale(),
            $request?->getSite()?->getPrimaryLocale(),
        ];

        $rows = DB::table('submissions as s')
            ->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')
            ->join('publication_settings as ps', 'ps.publication_id', '=', 'p.publication_id')
            ->whereIn('ps.setting_name', ['title', 'prefix'])
            ->whereIn('s.submission_id', $submissionIds)
            ->select('s.submission_id', 's.locale as submission_locale', 'ps.setting_name', 'ps.locale', 'ps.setting_value')
            ->get();

        $data = [];
        foreach ($rows as $row) {
            $id = (int) $row->submission_id;
            $data[$id]['submissionLocale'] = $row->submission_locale;
            $data[$id][$row->setting_name][$row->locale] = $row->setting_value;
        }

        $titles = [];
        foreach ($data as $id => $entry) {
            $candidates = $entry['title'] ?? [];
            $locales = array_filter(array_unique(array_map(fn($locale) => $locale ?? $entry['submissionLocale'], $precedence)));
            $usedLocale = null;
            foreach ($locales as $locale) {
                if (!empty($candidates[$locale])) {
                    $usedLocale = $locale;
                    break;
                }
            }
            if ($usedLocale === null) {
                foreach ($candidates as $locale => $value) {
                    if (!empty($value)) {
                        $usedLocale = $locale;
                        break;
                    }
                }
            }
            if ($usedLocale === null) {
                continue;
            }

            $title = htmlspecialchars_decode(strip_tags((string) $candidates[$usedLocale]));
            $prefix = $entry['prefix'][$usedLocale] ?? null;
            $titles[$id] = $prefix ? $prefix . ' ' . $title : $title;
        }

        return $titles;
    }
}
