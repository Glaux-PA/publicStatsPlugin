{**
 * plugins/generic/publicStats/templates/sections/decisions.tpl
 *
 * Copyright (c) 2026 Universitat Rovira i Virgili
 * Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Editorial sections: decision times and rejection rate.
 *}
{* First decision days section *}
<div id="first-decision-stats" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.firstDecisionDaysTitle"}{if $selectedYear}
            ({$selectedYear}){/if}
        </h1>
        <p class="content-subtitle">
            {translate key="plugins.generic.publicStats.firstDecisionDaysDescription"}
        </p>
    </div>
    <div class="stats-grid">
        {* Summary cards *}
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.averageDaysReviewed"}
                </h2>
            </div>
            <div class="card-body">
                <div id="firstDecisionAverageReviewed" class="ps-text-center">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>

        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.averageDaysAll"}</h2>
            </div>
            <div class="card-body">
                <div id="firstDecisionAverageAll" class="ps-text-center">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.recentDecisions"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.dateSubmitted"}</th>
                                <th>{translate key="plugins.generic.publicStats.decision"}</th>
                                <th>{translate key="plugins.generic.publicStats.dateDecided"}</th>
                                <th>{translate key="plugins.generic.publicStats.daysFirstDecision"}</th>
                            </tr>
                        </thead>
                        <tbody id="firstDecisionTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Acceptance to publication days section *}
<div id="acceptance-publication-stats" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">
            {translate key="plugins.generic.publicStats.acceptancePublicationDaysTitle"}{if $selectedYear}
            ({$selectedYear}){/if}
        </h1>
        <p class="content-subtitle">
            {translate key="plugins.generic.publicStats.acceptancePublicationDaysDescription"}
        </p>
    </div>
    <div class="stats-grid">
        {* Summary Cards *}
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.avgDaysReviewedPublications"}</h2>
            </div>
            <div class="card-body">
                <div id="publicationAverageReviewed" class="ps-text-center">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>

        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.avgDaysAllPublications"}
                </h2>
            </div>
            <div class="card-body">
                <div id="publicationAverageAll" class="ps-text-center">
                    {* Populated by JavaScript *}
                </div>
            </div>
        </div>
        <div class="stats-card">
            <div class="card-header">
                <h2 class="card-title">
                    {translate key="plugins.generic.publicStats.recentPublications"}
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{translate key="plugins.generic.publicStats.articleTitle"}</th>
                                <th>{translate key="plugins.generic.publicStats.dateSubmitted"}</th>
                                <th>{translate key="plugins.generic.publicStats.datePublished"}</th>
                                <th>{translate key="plugins.generic.publicStats.daysToPublication"}</th>
                            </tr>
                        </thead>
                        <tbody id="acceptancePublicationTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{* Rejection rate section *}
<div id="rejection-rate" class="content-section" hidden>
    <div class="content-header">
        <h1 class="content-title">{translate key="plugins.generic.publicStats.rejectionRateTitle"}</h1>
        <p class="content-subtitle">{translate key="plugins.generic.publicStats.rejectionRateDescription"}</p>
    </div>
    <div class="stats-grid">
        {* Summary metric cards *}
        <div id="rejectionRateSummary" class="ps-span-2 ps-grid-2 ps-gap-24">
            {* Populated by JavaScript *}
        </div>

        {* Chart full width *}
        <div class="stats-card ps-span-2">
            <div class="card-header">
                <h2 class="card-title">{translate key="plugins.generic.publicStats.rejectionRatePercent"}</h2>
                <button type="button" data-reset-zoom="rejectionRateChart"
                    class="reset-zoom-btn">{translate key="plugins.generic.publicStats.resetZoom"}</button>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="rejectionRateChart"></canvas>
                </div>
            </div>
        </div>

        {* Table full width *}
        <div class="stats-card ps-span-2">
            <div class="card-body">
                <div class="table-container">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>{translate key="plugins.generic.publicStats.year"}</th>
                                <th>{translate key="plugins.generic.publicStats.received"}</th>
                                <th>{translate key="plugins.generic.publicStats.declined"}</th>
                                <th>{translate key="plugins.generic.publicStats.rejectionRatePercent"}</th>
                            </tr>
                        </thead>
                        <tbody id="rejectionRateTableBody">
                            {* Populated by JavaScript *}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
