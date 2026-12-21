{**
 * plugins/generic/publicStats/templates/sections/general.tpl
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * General statistics sections.
 *}
{* Monthly trends section *}
<div id="monthly-trends" class="content-section"{if $defaultSection !== 'monthly-trends'} hidden{/if}>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.monthlyOverview"}{if $selectedYear}
            ({$selectedYear}){/if}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.downloadsViewsOverYear"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.activity"}</h2>
                <button type="button" data-reset-zoom="monthlyStatsChart"
                    class="reset-zoom-btn">{translate key="plugins.generic.publicStats.resetZoom"}</button>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="monthlyStatsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

{* Annual trends section *}
<div id="annual-trends" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.annualOverview"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.yearlyDownloadsViews"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.annualActivity"}</h2>
                <button type="button" data-reset-zoom="annualStatsChart"
                    class="reset-zoom-btn">{translate key="plugins.generic.publicStats.resetZoom"}</button>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="annualStatsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>


{* Geographic distribution section *}
<div id="geographic-distribution" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.geographicDistribution"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.worldwideDistribution"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.worldAccessMap"}</h2>
                <div class="map-legend">
                    <span class="legend-item">
                        <div class="legend-color ps-quartile-1"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.veryHighAccess"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-quartile-2"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.highAccess"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-quartile-3"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.mediumAccess"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-quartile-4"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.lowAccess"}</span>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div id="worldMap" class="map-container"></div>
            </div>
        </div>
        <div class="stats-card ps-mt-30">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topCountriesByAccess"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.country"}</th>
                                <th>{translate key="plugins.generic.publicStats.totalAccesses"}</th>
                            </tr>
                        </thead>
                        <tbody id="geographicTableBody" data-max-rows="20">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
{* Top downloaded articles section *}
<div id="general-downloads" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.mostDownloadedArticles"}{if $selectedYear}
            ({$selectedYear}){/if}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.rankingByDownloads"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topArticlesByDownloads"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.authors"}</th>
                                <th>{translate key="plugins.generic.publicStats.downloads"}</th>
                            </tr>
                        </thead>
                        <tbody id="topArticlesByDownloadsTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Top viewed articles section *}
<div id="general-views" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.mostViewedArticles"}{if $selectedYear}
            ({$selectedYear}){/if}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.rankingByViews"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topArticlesByViews"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.authors"}</th>
                                <th>{translate key="plugins.generic.publicStats.views"}</th>
                            </tr>
                        </thead>
                        <tbody id="topArticlesByViewsTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Issues section *}
<div id="general-issues" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.downloadsByIssue"}{if $selectedYear}
            ({$selectedYear}){/if}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.distributionAcrossIssues"}
        </p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.issueDistribution"}</h2>
                <div class="ps-text-right">
                    <label for="issueChartLimit" class="ps-mr-10">
                        {translate key="plugins.generic.publicStats.showTop"}
                    </label>
                    <select id="issueChartLimit" data-action="updateIssueChart">
                        <option value="5" selected>5</option>
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="20">20</option>
                        <option value="25">25</option>
                        <option value="30">30</option>
                        <option value="all">{translate key="plugins.generic.publicStats.all"}
                        </option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-container ps-chart-tall">

                    <canvas id="issueStatsChart"></canvas>
                </div>
            </div>
        </div>
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.statsByIssue"}{if $selectedYear}
                    ({$selectedYear}){/if}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th class="ps-th-narrow">#</th>
                                <th>{translate key="plugins.generic.publicStats.issue"}</th>
                                <th>{translate key="plugins.generic.publicStats.downloads"}</th>
                                <th>{translate key="plugins.generic.publicStats.views"}</th>
                                <th>{translate key="plugins.generic.publicStats.total"}</th>
                                <th>{translate key="plugins.generic.publicStats.articles"}</th>
                            </tr>
                        </thead>
                        <tbody id="issueStatsTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Language distribution section *}
<div id="general-languages" class="content-section" hidden>
    {* Issue filter - same style as global year selector *}
    <div class="year-selector-container">
        <label for="languageIssueFilter">{translate key="plugins.generic.publicStats.filterByIssue"}</label>
        <select id="languageIssueFilter" data-action="filterLanguagesByIssue">
            <option value="">{translate key="plugins.generic.publicStats.allIssues"}</option>
            {foreach from=$availableIssues item=issue}
                <option value="{$issue.id}">{$issue.label|escape}</option>
            {/foreach}
        </select>
    </div>

    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.languageDistribution"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.languageDistributionDesc"}
        </p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.articleLanguages"}</h2>
            </div>
            <div class="card-body">
                <div class="chart-container ps-chart-tall">
                    <canvas id="languageStatsChart"></canvas>
                </div>
            </div>
        </div>
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.articlesByLanguage"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th class="ps-th-narrow">#</th>
                                <th class="ps-th-narrow"></th>
                                <th>{translate key="plugins.generic.publicStats.language"}</th>
                                <th>{translate key="plugins.generic.publicStats.articles"}</th>
                            </tr>
                        </thead>
                        <tbody id="languageStatsTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Language trends section *}
<div id="language-trends" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.languageTrends"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.languageTrendsDesc"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.languageTrendsChart"}
                </h2>
                <button type="button" data-reset-zoom="languageTrendsChart"
                    class="reset-zoom-btn">{translate key="plugins.generic.publicStats.resetZoom"}</button>
            </div>
            <div class="card-body">
                <div class="chart-container ps-chart-tall">
                    <canvas id="languageTrendsChart"></canvas>
                </div>
            </div>
        </div>
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.summary"}</h2>
            </div>
            <div class="card-body">
                <div id="languageTrendsSummary" class="ps-grid-2">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>
    </div>
</div>

{* Sections section *}
<div id="general-sections" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.downloadsBySection"}{if $selectedYear}
            ({$selectedYear}){/if}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.distributionAcrossSections"}
        </p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.sectionDistribution"}
                </h2>

            </div>
            <div class="card-body">
                <div class="chart-container ps-chart-tall">
                    <canvas id="sectionStatsChart"></canvas>
                </div>
            </div>
        </div>
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.statsBySection"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th class="ps-th-narrow">#</th>
                                <th class="ps-th-narrow"></th>
                                <th>{translate key="plugins.generic.publicStats.section"}</th>
                                <th>{translate key="plugins.generic.publicStats.downloads"}</th>
                                <th>{translate key="plugins.generic.publicStats.views"}</th>
                                <th>{translate key="plugins.generic.publicStats.total"}</th>
                                <th>{translate key="plugins.generic.publicStats.articles"}</th>
                            </tr>
                        </thead>
                        <tbody id="sectionStatsTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
