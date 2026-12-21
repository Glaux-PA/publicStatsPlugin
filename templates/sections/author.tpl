{**
 * plugins/generic/publicStats/templates/sections/author.tpl
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Individual author statistics section.
 *}
<div id="author-individual-stats" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.authorIndividualStats"}</h1>
        <p class="content-subtitle">
            {translate key="plugins.generic.publicStats.authorIndividualStatsDescription"}</p>
    </div>

    {* Filters *}
    <div class="year-selector-container">
        <div class="filter-group">
            <div>
                <label
                    for="authorSelector">{translate key="plugins.generic.publicStats.selectAuthor"}</label>
                <input type="search" id="authorSearch" class="ps-author-search" autocomplete="off"
                    placeholder="{translate key="plugins.generic.publicStats.searchAuthor"}"
                    aria-label="{translate key="plugins.generic.publicStats.searchAuthor"}"
                    data-action="searchAuthor">
                <select id="authorSelector" data-action="changeAuthor">
                    <option value="">{translate key="plugins.generic.publicStats.selectAuthorPlaceholder"}
                    </option>
                    {* Populated by JavaScript *}
                </select>
            </div>
        </div>
    </div>

    {* Author info card *}
    <div id="authorInfoCard" hidden>
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.authorInformation"}</h2>
            </div>
            <div class="card-body">
                <div id="authorInfoContent">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>
    </div>

    {* Summary statistics *}
    <div id="authorSummarySection" hidden>
        <div class="stats-grid ps-grid-auto ps-mt-20">
            {* Total articles *}
            <div class="stats-card">
                <div class="card-header">
                    <h2 class="card-title">{translate key="plugins.generic.publicStats.totalArticles"}</h2>
                </div>
                <div class="card-body">
                    <div id="authorTotalArticles" class="ps-figure ps-color-primary">
                        {* Populated by JavaScript *}
                    </div>
                </div>
            </div>

            {* Total downloads *}
            <div class="stats-card">
                <div class="card-header">
                    <h2 class="card-title">{translate key="plugins.generic.publicStats.totalDownloads"}</h2>
                </div>
                <div class="card-body">
                    <div id="authorTotalDownloads" class="ps-figure ps-figure-downloads">
                        {* Populated by JavaScript *}
                    </div>
                </div>
            </div>

            {* Total views *}
            <div class="stats-card">
                <div class="card-header">
                    <h2 class="card-title">{translate key="plugins.generic.publicStats.totalViews"}</h2>
                </div>
                <div class="card-body">
                    <div id="authorTotalViews" class="ps-figure ps-figure-views">
                        {* Populated by JavaScript *}
                    </div>
                </div>
            </div>

            {* Avg downloads *}
            <div class="stats-card">
                <div class="card-header">
                    <h2 class="card-title">
                        {translate key="plugins.generic.publicStats.avgDownloadsPerArticle"}</h2>
                </div>
                <div class="card-body">
                    <div id="authorAvgDownloads" class="ps-figure ps-figure-avg-downloads">
                        {* Populated by JavaScript *}
                    </div>
                </div>
            </div>

            {* Avg views *}
            <div class="stats-card">
                <div class="card-header">
                    <h2 class="card-title">{translate key="plugins.generic.publicStats.avgViewsPerArticle"}
                    </h2>
                </div>
                <div class="card-body">
                    <div id="authorAvgViews" class="ps-figure ps-figure-avg-views">
                        {* Populated by JavaScript *}
                    </div>
                </div>
            </div>

            {* Total accesses *}
            <div class="stats-card">
                <div class="card-header">
                    <h2 class="card-title">{translate key="plugins.generic.publicStats.totalAccesses"}</h2>
                </div>
                <div class="card-body">
                    <div id="authorTotalAccesses" class="ps-figure ps-figure-accesses">
                        {* Populated by JavaScript *}
                    </div>
                </div>
            </div>

        </div>
    </div>


    {* Articles table *}
    <div id="authorArticlesSection" hidden>
        <div class="stats-card ps-mt-30">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.authorArticles"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.datePublished"}</th>
                                <th>{translate key="plugins.generic.publicStats.section"}</th>
                                <th>{translate key="plugins.generic.publicStats.downloads"}</th>
                                <th>{translate key="plugins.generic.publicStats.views"}</th>
                                <th>{translate key="plugins.generic.publicStats.total"}</th>
                            </tr>
                        </thead>
                        <tbody id="authorArticlesTableBody" data-max-rows="50">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {* Co-Authors section *}
    <div id="authorCoAuthorsSection" hidden>
        <div class="stats-card ps-mt-30">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.frequentCoAuthors"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.coAuthorName"}</th>
                                <th>{translate key="plugins.generic.publicStats.affiliation"}</th>
                                <th>{translate key="plugins.generic.publicStats.collaborations"}</th>
                            </tr>
                        </thead>
                        <tbody id="authorCoAuthorsTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
