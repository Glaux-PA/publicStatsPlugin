# Changelog

The entries from before this file existed are reconstructed from the git
history and from the release numbers in version.xml.

## 2.1.1.0 - 2026-12-20

For OJS 3.5. Branches main and stable-3_5_0.

- The decision sections show summary figures and anonymous lists.
- Rankings only include published articles.
- The full CSV report only includes the enabled sections.
- Unused endpoints are removed.
- Statistics load faster.
- OpenAlex data loads faster, and the page updates by itself when it is ready.
- The OpenAlex API key can be replaced or removed in the settings.
- The impact data can be recalculated from the settings.
- The maps show all countries.
- Fixed some errors in the citation, language and author data.
- Long tables have a "Show all" button, and you can search the author list.
- Loading errors are shown on the page, with a button to try again.
- Fixed the back button, the reset zoom buttons and the "All" option in some charts.
- The charts and maps use the color chosen in the settings.
- The map server can be changed in the settings.
- Months, numbers and sorting follow the language of the page, and the author card shows the country name.
- The reviewer list can be exported to CSV.
- Export buttons use the current year and filters.
- After an update, browsers load the new scripts and styles, and the cached data is renewed.
- Charts and the year list start at the first year with data.
- Fixed CSV exports being blocked for good after ten downloads.
- Fixed some CSV exports showing old data or the wrong number of rows.
- All statistics requests have a limit per minute, not only the CSV exports.
- The statistics page returns "not found" when all sections are turned off.
- The reviewer list leaves out disabled users.
- Improved the handling of titles and links on the page.
- Updated chartjs-plugin-zoom to 2.2.0.
- Removed unused code.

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
