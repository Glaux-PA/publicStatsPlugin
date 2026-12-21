{**
 * plugins/generic/publicStats/templates/sections/sidebar.tpl
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Sidebar navigation of the statistics page.
 *}
{* Sidebar navigation *}
<div class="sidebar">
    <div class="sidebar-header">
        <h1>{translate key="plugins.generic.publicStats.statistics"}</h1>
    </div>

    {* General statistics section *}
    <div class="sidebar-section" data-group="general">
        <div class="section-header">
            <div class="section-title" data-toggle-section="general">
                <i class="fa-solid fa-chart-pie section-icon"></i>
                <span>{translate key="plugins.generic.publicStats.generalStatistics"}</span>
                <span class="section-toggle"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
        </div>
        <div class="section-content" id="general-content">
            <ul class="sidebar-menu">
                <li class="menu-item">
                    <div class="menu-link" data-section="monthly-trends">
                        {translate key="plugins.generic.publicStats.monthlyTrends"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="annual-trends">
                        {translate key="plugins.generic.publicStats.annualTrends"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="general-downloads">
                        {translate key="plugins.generic.publicStats.contributionsDownloads"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="general-views">
                        {translate key="plugins.generic.publicStats.contributionsViews"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="general-sections">
                        {translate key="plugins.generic.publicStats.sections"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="general-issues">
                        {translate key="plugins.generic.publicStats.issues"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="general-languages">
                        {translate key="plugins.generic.publicStats.languageDistribution"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="language-trends">
                        {translate key="plugins.generic.publicStats.languageTrends"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="geographic-distribution">
                        {translate key="plugins.generic.publicStats.geographicDistribution"}</div>
                </li>
            </ul>
        </div>
    </div>


    {* Editorial statistics section *}
    <div class="sidebar-section" data-group="editorial">
        <div class="section-header">
            <div class="section-title" data-toggle-section="editorial">
                <i class="fa-solid fa-pen-to-square section-icon"></i>
                <span>{translate key="plugins.generic.publicStats.editorialStatistics"}</span>
                <span class="section-toggle"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
        </div>
        <div class="section-content section-collapsed" id="editorial-content">
            <ul class="sidebar-menu">
                <li class="menu-item">
                    <div class="menu-link" data-section="author-individual-stats">
                        {translate key="plugins.generic.publicStats.authorIndividualStats"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="editorial-submissions">
                        {translate key="plugins.generic.publicStats.monthlyContributions"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="editorial-annual">
                        {translate key="plugins.generic.publicStats.annualContributions"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="authors-by-country">
                        {translate key="plugins.generic.publicStats.authorsByCountry"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="authors-by-institution">
                        {translate key="plugins.generic.publicStats.authorsByInstitution"}
                    </div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="reviewers-by-country">
                        {translate key="plugins.generic.publicStats.reviewersByCountry"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="reviewers-by-institution">
                        {translate key="plugins.generic.publicStats.reviewersByInstitution"}
                    </div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="reviewer-list">
                        {translate key="plugins.generic.publicStats.reviewerList"}
                    </div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="first-decision-stats">
                        {translate key="plugins.generic.publicStats.firstDecisionDays"}
                    </div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="acceptance-publication-stats">
                        {translate key="plugins.generic.publicStats.acceptancePublicationDays"}
                    </div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="rejection-rate">
                        {translate key="plugins.generic.publicStats.rejectionRate"}
                    </div>
                </li>
            </ul>
        </div>
    </div>


    {* Article reach section *}
    <div class="sidebar-section" data-group="reach">
        <div class="section-header">
            <div class="section-title" data-toggle-section="reach">
                <i class="fa-solid fa-globe section-icon"></i>
                <span>{translate key="plugins.generic.publicStats.articleReach"}</span>
                <span class="section-toggle"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
        </div>
        <div class="section-content section-collapsed" id="reach-content">
            <ul class="sidebar-menu">
                <li class="menu-item">
                    <div class="menu-link" data-section="recent-downloads">
                        {translate key="plugins.generic.publicStats.mostDownloaded60Days"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="recent-views">
                        {translate key="plugins.generic.publicStats.mostViewed60Days"}</div>
                </li>
            </ul>
        </div>
    </div>
    <div class="sidebar-section" data-group="impact">
        <div class="section-header">
            <div class="section-title" data-toggle-section="impact">
                <i class="fa-solid fa-chart-line section-icon"></i>
                <span>{translate key="plugins.generic.publicStats.impactAnalysis"}</span>
                <span class="section-toggle"><i class="fa-solid fa-chevron-down"></i></span>
            </div>
        </div>
        <div class="section-content section-collapsed" id="impact-content">
            <ul class="sidebar-menu">

                <li class="menu-item">
                    <div class="menu-link" data-section="top-cited">
                        {translate key="plugins.generic.publicStats.topCitedArticles"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="citation-evolution">
                        {translate key="plugins.generic.publicStats.citationEvolution"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="open-access-stats">
                        {translate key="plugins.generic.publicStats.openAccessStats"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="thematic-profile">
                        {translate key="plugins.generic.publicStats.thematicProfile"}</div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="citations-map">
                        {translate key="plugins.generic.publicStats.citationsByCountry"}
                    </div>
                </li>
                <li class="menu-item">
                    <div class="menu-link" data-section="citing-journals">
                        {translate key="plugins.generic.publicStats.citingJournals"}
                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>
