{**
 * plugins/generic/publicStats/templates/sections/reach.tpl
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Reach sections: most downloaded and viewed in the last 60 days.
 *}
{* Recent top downloaded articles section *}
<div id="recent-downloads" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.mostDownloadedArticles"}
            {translate key="plugins.generic.publicStats.last60Days"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.rankingByRecentDownloads"}
        </p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.topArticlesByRecentDownloads"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.downloads"}</th>
                            </tr>
                        </thead>
                        <tbody id="recentTopDownloadsTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Recent top viewed articles section *}
<div id="recent-views" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.mostViewedArticles"}
            {translate key="plugins.generic.publicStats.last60Days"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.rankingByRecentViews"}</p>
    </div>
    <div class="stats-grid">
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.topArticlesByRecentViews"}</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.views"}</th>
                            </tr>
                        </thead>
                        <tbody id="recentTopViewsTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
