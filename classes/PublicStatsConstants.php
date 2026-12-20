<?php

/**
 * @file plugins/generic/publicStats/classes/PublicStatsConstants.php
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class PublicStatsConstants
 * @ingroup plugins_generic_publicStats
 *
 * @brief Centralized constants for the Public Statistics plugin.
 */

declare(strict_types=1);

namespace APP\plugins\generic\publicStats\classes;

class PublicStatsConstants
{
    public const DEFAULT_MAP_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

    public const DEFAULT_MAP_TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>';

    public const MAP_TILE_URL_PATTERN = '~^(?=.*\{z\})(?=.*\{x\})(?=.*\{y\})https?://(?:[^\s{}"\'<>\\\\]|\{[szxyr]\})+$~';

    /** Lower bound for year-based filters and selectors. */
    public const MIN_YEAR = 1990;

    /** Cache TTL for local stats (1 hour). */
    public const CACHE_TTL_INTERNAL = 3600;

    public const CSV_LIMIT_DEFAULT = 100;

    public const CSV_LIMIT_MAX = 500;

    public const RATE_LIMIT_JSON = 300;

    public const RATE_LIMIT_CSV = 10;

    /** Cache TTL for OpenAlex aggregates (7 days). */
    public const CACHE_TTL_EXTERNAL = 604800;

    public const CACHE_TTL_RESULT = 2592000;

    public const MAX_OPENALEX_FAILURES = 3;

    public const CACHE_LOCK_TTL = 180;

    public const CACHE_LOCK_WAIT_TRIES = 5;

    public const CACHE_LOCK_WAIT_DELAY = 200000;

    public const CACHE_STALE_FACTOR = 24;

    public const MAX_INLINE_JOB_SUBMISSIONS = 100;

    public const JOB_CHUNK_DELAY = 3;

    public const JOB_LOCK_TTL = 600;

    public const JOB_FAILURE_COOLDOWN = 1800;

    /** Microsecond delay between OpenAlex API calls (~10 req/s, polite-pool safe). */
    public const OPENALEX_RATE_LIMIT_DELAY = 100000;

    public const SECTION_GROUPS = [
        'general'   => 'plugins.generic.publicStats.settings.section.general',
        'editorial' => 'plugins.generic.publicStats.settings.section.editorial',
        'reach'     => 'plugins.generic.publicStats.settings.section.reach',
        'impact'    => 'plugins.generic.publicStats.settings.section.impact',
    ];

    public const OPT_IN_SUBSECTIONS = [
        'reviewer-list',
        'author-individual-stats',
    ];

    /** Subsections by group: content-section id => sidebar label key. Order = sidebar order. */
    public const SUBSECTIONS = [
        'general' => [
            'monthly-trends'          => 'plugins.generic.publicStats.monthlyTrends',
            'annual-trends'           => 'plugins.generic.publicStats.annualTrends',
            'general-downloads'       => 'plugins.generic.publicStats.contributionsDownloads',
            'general-views'           => 'plugins.generic.publicStats.contributionsViews',
            'general-sections'        => 'plugins.generic.publicStats.sections',
            'general-issues'          => 'plugins.generic.publicStats.issues',
            'general-languages'       => 'plugins.generic.publicStats.languageDistribution',
            'language-trends'         => 'plugins.generic.publicStats.languageTrends',
            'geographic-distribution' => 'plugins.generic.publicStats.geographicDistribution',
        ],
        'editorial' => [
            'author-individual-stats'      => 'plugins.generic.publicStats.authorIndividualStats',
            'editorial-submissions'        => 'plugins.generic.publicStats.monthlyContributions',
            'editorial-annual'             => 'plugins.generic.publicStats.annualContributions',
            'authors-by-country'           => 'plugins.generic.publicStats.authorsByCountry',
            'authors-by-institution'       => 'plugins.generic.publicStats.authorsByInstitution',
            'reviewers-by-country'         => 'plugins.generic.publicStats.reviewersByCountry',
            'reviewers-by-institution'     => 'plugins.generic.publicStats.reviewersByInstitution',
            'reviewer-list'                => 'plugins.generic.publicStats.reviewerList',
            'first-decision-stats'         => 'plugins.generic.publicStats.firstDecisionDays',
            'acceptance-publication-stats' => 'plugins.generic.publicStats.acceptancePublicationDays',
            'rejection-rate'               => 'plugins.generic.publicStats.rejectionRate',
        ],
        'reach' => [
            'recent-downloads' => 'plugins.generic.publicStats.mostDownloaded60Days',
            'recent-views'     => 'plugins.generic.publicStats.mostViewed60Days',
        ],
        'impact' => [
            'top-cited'          => 'plugins.generic.publicStats.topCitedArticles',
            'citation-evolution' => 'plugins.generic.publicStats.citationEvolution',
            'open-access-stats'  => 'plugins.generic.publicStats.openAccessStats',
            'thematic-profile'   => 'plugins.generic.publicStats.thematicProfile',
            'citations-map'      => 'plugins.generic.publicStats.citationsByCountry',
            'citing-journals'    => 'plugins.generic.publicStats.citingJournals',
        ],
    ];
}
