{**
 * plugins/generic/publicStats/templates/sections/editorial.tpl
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Editorial sections: submissions, authors and reviewers.
 *}
{* Editorial submissions section *}
<div id="editorial-submissions" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.submissionsOverview"}{if $selectedYear}
            ({$selectedYear}){/if}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.monthlySubmissionsTracking"}
        </p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.submissionActivity"}</h2>
                <button type="button" data-reset-zoom="editorialStatsChart"
                    class="reset-zoom-btn">{translate key="plugins.generic.publicStats.resetZoom"}</button>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="editorialStatsChart"></canvas>
                </div>
            </div>
        </div>

        {* Summary of totals *}
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.summary"}</h2>
            </div>
            <div class="card-body">
                <div id="editorialSummary" class="ps-grid-2">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>
    </div>
</div>

{* Editorial annual section *}
<div id="editorial-annual" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.annualSubmissionsOverview"}
        </h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.yearlySubmissionsTracking"}
        </p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.annualSubmissionActivity"}</h2>
                <button type="button" data-reset-zoom="editorialAnnualChart"
                    class="reset-zoom-btn">{translate key="plugins.generic.publicStats.resetZoom"}</button>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="editorialAnnualChart"></canvas>
                </div>
            </div>
        </div>

        {* Summary of totals *}
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.allTimeSummary"}</h2>
            </div>
            <div class="card-body">
                <div id="editorialAnnualSummary" class="ps-grid-2">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>
    </div>
</div>

{* Authors by country section *}
<div id="authors-by-country" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.authorsByCountryTitle"}</h1>
        <p class="content-subtitle">
            {translate key="plugins.generic.publicStats.authorsByCountryDescription"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card ps-span-2">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.authorsWorldMap"}</h2>
                <div class="map-legend">
                    <span class="legend-item">
                        <div class="legend-color ps-scale-1"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.authors100plus"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-2"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.authors50to99"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-3"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.authors20to49"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-4"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.authors10to19"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-5"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.authorsLessThan10"}</span>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div id="authorsWorldMap" class="ps-map-tall"></div>
            </div>
        </div>

        <div class="stats-card ps-span-2">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topCountriesByAuthors"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.country"}</th>
                                <th>{translate key="plugins.generic.publicStats.numberOfAuthors"}</th>
                            </tr>
                        </thead>
                        <tbody id="authorsByCountryTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Authors by institution section *}
<div id="authors-by-institution" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.authorsByInstitutionTitle"}
        </h1>
        <p class="content-subtitle">
            {translate key="plugins.generic.publicStats.authorsByInstitutionDescription"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.institutionDistribution"}
                </h2>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="institutionStatsChart"></canvas>
                </div>
            </div>
        </div>

        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topInstitutions"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th class="ps-th-narrow"></th>
                                <th>{translate key="plugins.generic.publicStats.institution"}</th>
                                <th>{translate key="plugins.generic.publicStats.numberOfAuthors"}</th>
                            </tr>
                        </thead>
                        <tbody id="institutionStatsTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Reviewers by country section *}
<div id="reviewers-by-country" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.reviewersByCountryTitle"}</h1>
        <p class="content-subtitle">
            {translate key="plugins.generic.publicStats.reviewersByCountryDescription"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card ps-span-2">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.reviewersWorldMap"}</h2>
                <div class="map-legend">
                    <span class="legend-item">
                        <div class="legend-color ps-scale-1"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.reviewers100plus"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-2"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.reviewers50to99"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-3"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.reviewers20to49"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-4"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.reviewers10to19"}</span>
                    </span>
                    <span class="legend-item">
                        <div class="legend-color ps-scale-5"></div>
                        <span>{translate key="plugins.generic.publicStats.legend.reviewersLessThan10"}</span>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div id="reviewersWorldMap" class="ps-map-tall"></div>
            </div>
        </div>

        <div class="stats-card ps-span-2">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topCountriesByReviewers"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.country"}</th>
                                <th>{translate key="plugins.generic.publicStats.numberOfReviewers"}</th>
                            </tr>
                        </thead>
                        <tbody id="reviewersByCountryTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Reviewers by institution section *}
<div id="reviewers-by-institution" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.reviewersByInstitutionTitle"}
        </h1>
        <p class="content-subtitle">
            {translate key="plugins.generic.publicStats.reviewersByInstitutionDescription"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.reviewerInstitutionDistribution"}
                </h2>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="reviewerInstitutionStatsChart"></canvas>
                </div>
            </div>
        </div>

        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.topReviewerInstitutions"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th class="ps-th-narrow"></th>
                                <th>{translate key="plugins.generic.publicStats.institution"}</th>
                                <th>{translate key="plugins.generic.publicStats.numberOfReviewers"}</th>
                            </tr>
                        </thead>
                        <tbody id="reviewerInstitutionStatsTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Reviewer list section *}
<div id="reviewer-list" class="content-section" hidden>
    <div class="year-selector-container">
        <label for="reviewerListYearFilter">{translate key="plugins.generic.publicStats.selectYear"}</label>
        <select id="reviewerListYearFilter" data-action="filterReviewerListByYear">
            <option value="">{translate key="plugins.generic.publicStats.allTime"}</option>
            {foreach from=$availableYears item=year}
                <option value="{$year}">{$year}</option>
            {/foreach}
        </select>
    </div>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.reviewerListTitle"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.reviewerListDescription"}
        </p>
    </div>
    <div class="stats-grid">
        <div class="stats-card ps-span-2">
            <div class="card-header">
                <h2 class="card-title" id="reviewerListCardTitle">
                    {translate key="plugins.generic.publicStats.reviewerListCardTitle"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.name"}</th>
                                <th>{translate key="plugins.generic.publicStats.institution"}</th>
                                <th>{translate key="plugins.generic.publicStats.country"}</th>
                            </tr>
                        </thead>
                        <tbody id="reviewerListTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
