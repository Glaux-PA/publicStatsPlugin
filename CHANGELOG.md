# Changelog

The entries from before this file existed are reconstructed from the git
history and from the release numbers in version.xml.

## 2.1.1.0 - 2026-12-20

For OJS 3.5. Branches main and stable-3_5_0.

- The first decision and acceptance to publication sections show summary figures and anonymous lists of decisions and published articles.
- The most downloaded and most viewed rankings only list published articles.
- Changed how authors are identified in the author statistics.
- The full CSV report only includes the sections that are enabled.
- Endpoints that the page never used are removed: totalEnriched, externalCitations, citingInstitutions (and its CSV export), sectionsList, articleCitationTimeline, topicsDistribution, topCitedArticles and authorsList.
- Errors from the JSON endpoints return the right HTTP status code on OJS 3.5.
- Far fewer database queries in the issue, section, editorial, author and reviewer statistics. CSV exports are cached.
- The language export no longer picks the wrong issue when its id is over 1000.
- OpenAlex data is computed in smaller chunks, so visitors wait less when OJS runs the jobs inside web requests. After a failure the plugin keeps the last good data and waits 30 minutes before trying again.
- Articles are looked up in OpenAlex in batches instead of one by one, and requests only ask for the fields that are used.
- The Impact sections refresh on their own while the data is being computed.
- Settings: the OpenAlex API key can be replaced or removed, invalid values show an error, and the impact data can be recalculated.
- The geographic distribution covers every country, as the OJS statistics do, instead of the first 50, and the maps can draw all of them.
- The most cited ranking by year looks at every article instead of the 100 most cited ones.
- An article with galleys in two variants of a language, such as es_ES and es_MX, counts once for that language.
- Author links no longer depend on the language of the page.
- Choosing a year without data no longer leaves the previous chart on screen.
- When the author, issue or year changes quickly, the last choice is the one shown.
- Loading errors appear inside the page with a button to try again, instead of a browser alert.
- The back and forward buttons of the browser work after changing the year.
- The reset zoom buttons work in every chart.
- Long tables start with the first rows and a button to show all, and the author list can be searched.
- The page works in journals whose path contains "total".
- The README explains that the plugin folder must be named publicStats.

## 2.1.0.0 - 2026-12-16

For OJS 3.5. Branches main and stable-3_5_0.

- French and Portuguese translations.
- OpenAlex API key setting.
- Citation data loads again for works with more than 200 citations.
- Temporary OpenAlex errors are no longer cached as missing DOIs.
- Export buttons use the configured color.
- Editorial statistics now match the OJS editorial statistics.
- Author statistics only count published articles.
- Small fixes.
- Test suite.

## 2.0.0.0 - 2026-09-21

For OJS 3.5. Branches main and stable-3_5_0.

- Support for OJS 3.5.
- Annual editorial contributions section.

## 1.2.1.0 - 2026-12-20

For OJS 3.4. Branch stable-3_4_0.

- The first decision and acceptance to publication sections show summary figures and anonymous lists of decisions and published articles.
- The most downloaded and most viewed rankings only list published articles.
- Changed how authors are identified in the author statistics.
- The full CSV report only includes the sections that are enabled.
- Endpoints that the page never used are removed: totalEnriched, externalCitations, citingInstitutions (and its CSV export), sectionsList, articleCitationTimeline, topicsDistribution, topCitedArticles and authorsList.
- Far fewer database queries in the issue, section, editorial, author and reviewer statistics. CSV exports are cached.
- The language export no longer picks the wrong issue when its id is over 1000.
- OpenAlex data is computed in smaller chunks, so visitors wait less when OJS runs the jobs inside web requests. After a failure the plugin keeps the last good data and waits 30 minutes before trying again.
- Articles are looked up in OpenAlex in batches instead of one by one, and requests only ask for the fields that are used.
- The Impact sections refresh on their own while the data is being computed.
- Settings: the OpenAlex API key can be replaced or removed, invalid values show an error, and the impact data can be recalculated.
- The README explains that the plugin folder must be named publicStats.

## 1.2.0.0 - 2026-12-16

For OJS 3.4. Branch stable-3_4_0.

- French and Portuguese translations.
- OpenAlex API key setting.
- Citation data loads again for works with more than 200 citations.
- Temporary OpenAlex errors are no longer cached as missing DOIs.
- Export buttons use the configured color.
- Editorial statistics now match the OJS editorial statistics.
- Author statistics only count published articles.
- Small fixes.
- Test suite.

## 1.1.0.0 - 2026-09-21

For OJS 3.4. Branch stable-3_4_0.

- Language trends and reviewer list sections.
- Rejection rate.
- OpenAlex data is calculated in background jobs.
- A visibility setting for each subsection.
- A configurable color for the interface.
- Catalan, English and Spanish translations.

## 1.0.0.0 - 2025-10-06

First version.
