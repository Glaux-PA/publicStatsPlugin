{**
 * plugins/generic/publicStats/templates/sections/impact.tpl
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Impact sections, based on OpenAlex.
 *}
{* Top cited articles section *}
<div id="top-cited" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.topCitedArticles"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.rankingByCitations"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topCitedArticles"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.authors"}</th>
                                <th>{translate key="plugins.generic.publicStats.year"}</th>
                                <th>{translate key="plugins.generic.publicStats.externalCitations"}</th>
                            </tr>
                        </thead>
                        <tbody id="topCitedArticlesTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Citation Evolution Section *}
<div id="citation-evolution" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.citationEvolution"}{if $selectedYear}
            ({$selectedYear}){/if}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.citationsPerYear"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.totalCitationsReceived"}
                </h2>
                <button type="button" data-reset-zoom="citationEvolutionChart"
                    class="reset-zoom-btn">{translate key="plugins.generic.publicStats.resetZoom"}</button>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="citationEvolutionChart"></canvas>
                </div>
            </div>
        </div>

        {* Cited articles table *}
        <div class="stats-card ps-mt-30">
            <div class="card-header">
                <h2 class="card-title" id="citedArticlesCardTitle">
                    {translate key="plugins.generic.publicStats.topCitedArticles"}
                </h2>
                <div class="ps-text-right">
                    <label for="citedArticlesYearFilter" class="ps-mr-10">
                        {translate key="plugins.generic.publicStats.selectYear"}
                    </label>
                    <select id="citedArticlesYearFilter" data-action="filterCitedArticlesByYear">
                        <option value="all">{translate key="plugins.generic.publicStats.allTime"}</option>
                        {foreach from=$availableYears item=year}
                            <option value="{$year}">{$year}</option>
                        {/foreach}
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.authors"}</th>
                                <th>{translate key="plugins.generic.publicStats.year"}</th>
                                <th>{translate key="plugins.generic.publicStats.externalCitations"}</th>
                            </tr>
                        </thead>
                        <tbody id="citedArticlesTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Open Access statistics section *}
<div id="open-access-stats" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.openAccessStats"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.oaDistribution"}</p>
    </div>
    <div class="stats-grid">
        {* Summary cards *}
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.overview"}</h2>
            </div>
            <div class="card-body">
                <div id="oaSummaryCards" class="ps-grid-auto">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>

        {* Distribution chart *}
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.oaDistribution"}</h2>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="oaDistributionChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>



{* Thematic profile section *}
<div id="thematic-profile" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.thematicProfile"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.topResearchAreas"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.areaDistribution"}</h2>
                <div class="ps-text-right">
                    <label for="thematicChartLimit" class="ps-mr-10">
                        {translate key="plugins.generic.publicStats.showTop"}
                    </label>
                    <select id="thematicChartLimit" data-action="updateThematicChart">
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
                <div class="chart-container ps-chart-taller">
                    <canvas id="thematicChart"></canvas>
                </div>
            </div>
        </div>

        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topResearchAreas"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th></th>
                                <th>{translate key="plugins.generic.publicStats.researchAreas"}</th>
                                <th>{translate key="plugins.generic.publicStats.articleCount"}</th>
                            </tr>
                        </thead>
                        <tbody id="thematicTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Citations by country map section *}
<div id="citations-map" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.citationsByCountry"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.citationsByCountryDesc"}</p>
    </div>
    <div class="stats-card">
        <div class="card-header">
            <h2 class="card-title">{translate key="plugins.generic.publicStats.citationsMapTitle"}</h2>
            <div class="map-legend">
                <span class="legend-item">
                    <div class="legend-color ps-quartile-1"></div>
                    <span>{translate key="plugins.generic.publicStats.legend.topQuartile"}</span>
                </span>
                <span class="legend-item">
                    <div class="legend-color ps-quartile-2"></div>
                    <span>{translate key="plugins.generic.publicStats.legend.thirdQuartile"}</span>
                </span>
                <span class="legend-item">
                    <div class="legend-color ps-quartile-3"></div>
                    <span>{translate key="plugins.generic.publicStats.legend.secondQuartile"}</span>
                </span>
                <span class="legend-item">
                    <div class="legend-color ps-quartile-4"></div>
                    <span>{translate key="plugins.generic.publicStats.legend.bottomQuartile"}</span>
                </span>
            </div>
        </div>
        <div class="card-body">
            <div id="citationsMapContainer" class="map-container"></div>
        </div>
    </div>

    <div class="stats-card ps-mt-30">
        <div class="card-header">
            <h2 class="card-title">{translate key="plugins.generic.publicStats.topCitingCountries"}</h2>
        </div>
        <div class="card-body">
            <div class="table-container">
                <table class="stats-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{translate key="plugins.generic.publicStats.country"}</th>
                            <th>{translate key="plugins.generic.publicStats.citations"}</th>
                        </tr>
                    </thead>
                    <tbody id="citationsMapTableBody" data-max-rows="20">
                        {* Populated by JavaScript *}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
{* Citing journals section *}
<div id="citing-journals" class="content-section" hidden>
    {* Year filter - same style as global year selector *}
    <div class="year-selector-container">
        <label
            for="citingJournalsYearFilter">{translate key="plugins.generic.publicStats.selectYear"}</label>
        <select id="citingJournalsYearFilter" data-action="filterCitingJournalsByYear">
            <option value="all">{translate key="plugins.generic.publicStats.allTime"}</option>
            {* Populated by JavaScript *}
        </select>
    </div>

    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.citingJournals"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.citingJournalsDesc"}</p>
    </div>

    <div class="stats-grid">
        {* Chart *}
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topCitingJournals"}
                </h2>
                <div class="ps-text-right">
                    <label for="journalsChartLimit" class="ps-mr-10">
                        {translate key="plugins.generic.publicStats.showTop"}
                    </label>
                    <select id="journalsChartLimit" data-action="updateJournalsChart">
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
                <div class="chart-container ps-chart-taller">
                    <canvas id="citingJournalsChart"></canvas>
                </div>
            </div>
        </div>

        {* Table *}
        <div class="stats-card ps-mt-30">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.allCitingJournals"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table ps-table-fixed" id="citingJournalsTable">
                        <thead>
                            <tr>
                                <th class="ps-th-narrow"></th>
                                <th class="ps-th-index">#</th>
                                <th class="ps-th-narrow"></th>
                                <th>{translate key="plugins.generic.publicStats.journalName"}</th>
                                <th class="ps-th-issn">{translate key="plugins.generic.publicStats.issn"}
                                </th>
                                <th class="ps-th-citations">
                                    {translate key="plugins.generic.publicStats.citations"}</th>
                            </tr>
                        </thead>
                        <tbody id="citingJournalsTableBody" data-max-rows="50" data-rows-per-item="2">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
