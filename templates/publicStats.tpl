{**
 * templates/publicStats.tpl
 * Public Statistics Display Template
 *}
{include file="frontend/components/header.tpl"}


{* Primary color theme variables. The static rules live in styles.css. *}
<style>
    :root {
        --ps-primary: {$primaryColor|default:'#8b2635'};
        --ps-primary-light: {$primaryColorLight|default:'#9b3645'};
        --ps-primary-dark: {$primaryColorDark|default:'#6b1e2a'};
        --ps-primary-darker: {$primaryColorDarker|default:'#5b1620'};
        --ps-primary-rgb: {$primaryColorRgb|default:'139, 38, 53'};
{foreach from=$colorScale key=step item=color}
        --ps-scale-{$step+1}: {$color};
{/foreach}
    }
</style>

{* Scripts and stylesheets are registered from the handler (setupAssets). *}

<script type="application/json" id="publicStatsConfig">{$publicStatsConfigJson nofilter}</script>

<div class="page page_statistics">
    <div class="container">

        {include file=$sectionTemplates.sidebar}

        {* Main content area *}
        <div class="main-content">
            <div id="loadingIndicator" class="loading-indicator" hidden>
                <div class="loading-content">
                    <div class="loading-spinner"></div>
                    <p>{translate key="plugins.generic.publicStats.loadingStats"}</p>
                </div>
            </div>


            {* Year selector *}
            <div class="year-selector-container">
                <label for="yearSelector">{translate key="plugins.generic.publicStats.selectYear"}</label>
                <select id="yearSelector" data-action="changeYear">
                    <option value="">{translate key="plugins.generic.publicStats.allTime"}</option>
                    {foreach from=$availableYears item=year}
                        <option value="{$year}" {if $selectedYear == $year}selected{/if}>{$year}</option>
                    {/foreach}
                </select>
            </div>

            {include file=$sectionTemplates.general}
            {include file=$sectionTemplates.editorial}
            {include file=$sectionTemplates.decisions}
            {include file=$sectionTemplates.reach}
            {include file=$sectionTemplates.impact}
            {include file=$sectionTemplates.author}
        </div>
    </div>
</div>

{include file="frontend/components/footer.tpl"}