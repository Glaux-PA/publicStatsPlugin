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

use APP\core\Application;
use APP\facades\Repo;
use PKP\submission\PKPSubmission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;
use APP\plugins\generic\publicStats\classes\PublicStatsConstants;
use APP\plugins\generic\publicStats\classes\CachesOnce;

abstract class BaseStatsService
{
    use CachesOnce;

    protected function getPublishedSubmissions(int $contextId): iterable
    {
        return Repo::submission()
            ->getCollector()
            ->filterByContextIds([$contextId])
            ->filterByStatus([PKPSubmission::STATUS_PUBLISHED])
            ->getMany();
    }

    protected function getDateRange(?string $dateStart = null, ?string $dateEnd = null): array
    {
        return [
            'start' => $dateStart ?? (PublicStatsConstants::MIN_YEAR . '0101'),
            'end' => $dateEnd ?? date('Ymd', strtotime('yesterday'))
        ];
    }

    protected function formatDateForDB(string $date): string
    {
        return date('Ymd', strtotime($date));
    }

    protected function isEmpty($data): bool
    {
        return $data === null || (is_array($data) && empty($data));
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
