<?php

/**
 * @file plugins/generic/publicStats/services/AuthorReviewerStatsService.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class AuthorReviewerStatsService
 * @ingroup plugins_generic_publicStats
 *
 * @brief Author and reviewer statistics: distributions by country/institution
 * and the per-year reviewer list.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\services;

use PKP\submission\PKPSubmission;
use APP\core\Application;
use APP\facades\Repo;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;
use PKP\i18n\LocaleConversion;
use Sokil\IsoCodes\IsoCodesFactory;
use APP\plugins\generic\publicStats\helpers\StatsAggregationHelper;

class AuthorReviewerStatsService
{
    public function __construct(
        private readonly IsoCodesFactory $isoCodes
    ) {}

    public function getAuthorsByCountry(int $contextId): ?array
    {
        $countryStats = DB::table('author_settings as aset')
            ->join('authors as a', 'a.author_id', '=', 'aset.author_id')
            ->join('submissions as s', 's.current_publication_id', '=', 'a.publication_id')
            ->where('s.context_id', $contextId)
            ->where('s.status', PKPSubmission::STATUS_PUBLISHED)
            ->where('aset.setting_name', 'country')
            ->where('aset.setting_value', '<>', '')
            ->groupBy('aset.setting_value')
            ->select('aset.setting_value as country', DB::raw('COUNT(*) as total'))
            ->pluck('total', 'country')
            ->map(fn($total) => (int) $total)
            ->all();

        return empty($countryStats)
            ? null
            : $this->formatCountryData($countryStats);
    }

    private function reviewerIds(int $contextId): Builder
    {
        return DB::table('review_assignments as ra')
            ->join('submissions as s', 's.submission_id', '=', 'ra.submission_id')
            ->where('s.context_id', $contextId)
            ->where('ra.declined', '<>', 1)
            ->where('ra.cancelled', '<>', 1)
            ->whereNotNull('ra.date_completed')
            ->select('ra.reviewer_id');
    }

    public function getReviewersByCountry(int $contextId): ?array
    {
        $countryStats = DB::table('users as u')
            ->whereIn('u.user_id', $this->reviewerIds($contextId))
            ->where('u.disabled', 0)
            ->whereNotNull('u.country')
            ->where('u.country', '<>', '')
            ->groupBy('u.country')
            ->select('u.country', DB::raw('COUNT(*) as total'))
            ->pluck('total', 'country')
            ->map(fn($total) => (int) $total)
            ->all();

        return empty($countryStats)
            ? null
            : $this->formatCountryData($countryStats);
    }

    public function getReviewersByInstitution(int $contextId): ?array
    {
        $rows = DB::table('user_settings as us')
            ->join('users as u', 'u.user_id', '=', 'us.user_id')
            ->whereIn('us.user_id', $this->reviewerIds($contextId))
            ->where('u.disabled', 0)
            ->where('us.setting_name', 'affiliation')
            ->orderBy('us.user_id')
            ->get(['us.user_id', 'us.locale', 'us.setting_value']);

        $affiliationsByUser = [];
        foreach ($rows as $row) {
            $affiliationsByUser[(int) $row->user_id][$row->locale] = $row->setting_value;
        }

        $institutionStats = [];
        foreach ($affiliationsByUser as $affiliations) {
            $affiliation = $this->pickLocalized($affiliations);
            if (empty($affiliation)) {
                continue;
            }
            $institutionStats[$affiliation] = ($institutionStats[$affiliation] ?? 0) + 1;
        }

        if (empty($institutionStats)) {
            return null;
        }

        arsort($institutionStats);

        return $this->formatInstitutionData($institutionStats);
    }

    private function pickLocalized(array $valuesByLocale, ?string $defaultLocale = null): ?string
    {
        $request = Application::get()->getRequest();
        $locales = array_filter(array_unique([
            Locale::getLocale(),
            $defaultLocale,
            $request?->getContext()?->getPrimaryLocale(),
            $request?->getSite()?->getPrimaryLocale(),
        ]));

        foreach ($locales as $locale) {
            if (!empty($valuesByLocale[$locale])) {
                return $valuesByLocale[$locale];
            }
        }
        foreach ($valuesByLocale as $value) {
            if (!empty($value)) {
                return $value;
            }
        }

        return null;
    }

    public function getAuthorsByInstitution(int $contextId): ?array
    {
        $rows = $this->publishedAffiliations($contextId)
            ->leftJoin('author_affiliation_settings as afs', fn(JoinClause $join) => $join
                ->on('afs.author_affiliation_id', '=', 'af.author_affiliation_id')
                ->where('afs.setting_name', 'name'))
            ->orderBy('af.author_affiliation_id')
            ->orderBy('afs.author_affiliation_setting_id')
            ->select([
                'af.author_affiliation_id',
                'af.ror',
                's.locale as submission_locale',
                'afs.locale',
                'afs.setting_value',
            ])
            ->cursor();

        $institutionStats = $this->countInstitutions($rows, $this->getRorNames($contextId));

        if (empty($institutionStats)) {
            return null;
        }

        arsort($institutionStats);

        return $this->formatInstitutionData($institutionStats);
    }

    private function publishedAffiliations(int $contextId): Builder
    {
        return DB::table('submissions as s')
            ->join('authors as a', 'a.publication_id', '=', 's.current_publication_id')
            ->join('author_affiliations as af', 'af.author_id', '=', 'a.author_id')
            ->where('s.context_id', $contextId)
            ->where('s.status', PKPSubmission::STATUS_PUBLISHED);
    }

    /**
     * Count the authors of each institution.
     *
     * Same names as Affiliation::getLocalizedName(), without loading an object
     * (and its queries) per author.
     *
     * @param iterable $rows One row per affiliation and locale, sorted by affiliation
     * @param array $rorNames Institution names by ROR
     */
    private function countInstitutions(iterable $rows, array $rorNames): array
    {
        $institutionStats = [];
        $current = null;
        $names = [];

        $count = function () use (&$institutionStats, &$current, &$names, $rorNames): void {
            if ($current === null) {
                return;
            }
            $ror = (string) $current->ror;
            $institution = array_key_exists($ror, $rorNames)
                ? $rorNames[$ror]
                : $this->pickLocalized($names, $current->submission_locale);

            if (!empty($institution)) {
                $institutionStats[$institution] = ($institutionStats[$institution] ?? 0) + 1;
            }
        };

        foreach ($rows as $row) {
            if ($current?->author_affiliation_id !== $row->author_affiliation_id) {
                $count();
                $current = $row;
                $names = [];
            }
            if ($row->locale !== null) {
                $names[$row->locale] = $row->setting_value;
            }
        }
        $count();

        return $institutionStats;
    }

    /**
     * Names of the RORs used by the published authors, in the language of the
     * page or, without it, in the display language of the ROR.
     */
    private function getRorNames(int $contextId): array
    {
        $rors = $this->publishedAffiliations($contextId)
            ->whereNotNull('af.ror')
            ->where('af.ror', '<>', '')
            ->distinct()
            ->pluck('af.ror');

        $locale = LocaleConversion::getIso1FromLocale(Locale::getLocale());

        $rorNames = [];
        foreach ($rors->chunk(500) as $chunk) {
            $rows = DB::table('rors as r')
                ->leftJoin('ror_settings as rs', fn(JoinClause $join) => $join
                    ->on('rs.ror_id', '=', 'r.ror_id')
                    ->where('rs.setting_name', 'name'))
                ->whereIn('r.ror', $chunk->all())
                ->get(['r.ror', 'r.display_locale', 'rs.locale', 'rs.setting_value']);

            foreach ($rows->groupBy('ror') as $ror => $settings) {
                $names = $settings->pluck('setting_value', 'locale');
                $rorNames[$ror] = $names[$locale] ?? $names[$settings->first()->display_locale] ?? null;
            }
        }

        return $rorNames;
    }

    /**
     * Get alphabetical list of reviewers who completed at least one review in the
     * given year, or all years when $year is null.
     */
    public function getReviewerList(int $contextId, ?int $year): ?array
    {
        $query = $this->reviewerIds($contextId)
            ->join('users as u', 'u.user_id', '=', 'ra.reviewer_id')
            ->where('u.disabled', 0);

        if ($year !== null) {
            $query->whereBetween('ra.date_completed', [
                "{$year}-01-01 00:00:00",
                "{$year}-12-31 23:59:59",
            ]);
        }

        $reviewerIds = $query
            ->distinct()
            ->pluck('ra.reviewer_id')
            ->map(fn($id) => (int) $id)
            ->all();

        if (empty($reviewerIds)) {
            return null;
        }

        $reviewers = Repo::user()
            ->getCollector()
            ->filterByUserIds($reviewerIds)
            ->getMany();

        // Render the public reviewer list in the journal's primary locale so it
        // is canonical and stays stable regardless of the visitor's UI language.
        $primaryLocale = Application::get()->getRequest()->getContext()?->getPrimaryLocale();

        $list = [];
        foreach ($reviewers as $reviewer) {
            $countryCode = $reviewer->getCountry();
            $countryName = null;
            if ($countryCode && strlen($countryCode) === 2) {
                try {
                    $country = $this->isoCodes->getCountries()->getByAlpha2($countryCode);
                    $countryName = $country ? $country->getLocalName() : $countryCode;
                } catch (\Exception $e) {
                    $countryName = $countryCode;
                }
            }

            $list[] = [
                'fullName'    => $reviewer->getFullName(true, false, $primaryLocale),
                'affiliation' => ($primaryLocale ? $reviewer->getAffiliation($primaryLocale) : null)
                    ?: $reviewer->getLocalizedAffiliation() ?: null,
                'country'     => $countryName,
            ];
        }

        StatsAggregationHelper::sortByName($list, 'fullName');

        return $list;
    }

    private function formatCountryData(array $countryStats): array
    {
        $formattedData = [];

        foreach ($countryStats as $countryCode => $count) {
            $countryCode = (string) $countryCode;
            if (strlen($countryCode) !== 2) {
                continue;
            }
            
            try {
                $country = $this->isoCodes->getCountries()->getByAlpha2($countryCode);
                $countryName = $country ? $country->getLocalName() : $countryCode;
            } catch (\Exception $e) {
                $countryName = $countryCode;
            }

            $formattedData[] = [
                'country_code' => $countryCode,
                'country_name' => $countryName,
                'total_count' => $count
            ];
        }
        
        usort($formattedData, fn($a, $b) => [$b['total_count'], $a['country_name']] <=> [$a['total_count'], $b['country_name']]);

        return $formattedData;
    }

    private function formatInstitutionData(array $institutionStats): array
    {
        $formattedData = [];
        
        foreach ($institutionStats as $institution => $count) {
            $formattedData[] = [
                'institution' => $institution,
                'total_count' => $count
            ];
        }

        return $formattedData;
    }
}