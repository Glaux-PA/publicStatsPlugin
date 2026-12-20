/**
 * Public Statistics Plugin - Orchestrator.
 *
 * Wires navigation, year changes, and page initialisation. All feature
 * modules live in sibling files and attach themselves to window.PublicStats:
 *
 *   statistics-helpers.js  (escapeHtml, Utils, ChartInstances, ChartConfig,
 *                           YEAR_FILTERABLE_SECTIONS, config, i18n, colors,
 *                           data, state)
 *   statistics-api.js      (PS.API, PS.Export)
 *   statistics-charts.js   (PS.Charts)
 *   statistics-tables.js   (PS.Tables)
 *   statistics-maps.js     (PS.Maps)
 *   statistics-impact.js   (PS.AuthorStats, PS.Impact)
 */
(function () {
  "use strict";

  const PS = window.PublicStats;
  const { Utils, YEAR_FILTERABLE_SECTIONS, config, i18n, state } = PS;
  const { API, Export, Charts, Tables, Maps, AuthorStats, Impact } = PS;
  const statsData = PS.data;

  const MAX_POLLS = 60;

  const Navigation = {
    toggleSection(sectionId) {
      const content = document.getElementById(sectionId + "-content");
      if (content) {
        const isCollapsed = content.classList.contains("section-collapsed");
        content.classList.toggle("section-collapsed");
        const section = content.closest(".sidebar-section");
        const toggle = section.querySelector(".section-toggle");
        if (toggle) {
          toggle.style.transform = isCollapsed
            ? "rotate(0deg)"
            : "rotate(-90deg)";
        }
      }
    },

    showSection(sectionId) {
      document.querySelectorAll(".content-section").forEach((section) => {
        section.hidden = true;
      });

      document.querySelectorAll(".menu-link").forEach((link) => {
        link.classList.remove("active");
      });

      const targetSection = document.getElementById(sectionId);
      if (targetSection) targetSection.hidden = false;

      const activeLink = document.querySelector(
        `.menu-link[data-section="${sectionId}"]`,
      );
      if (activeLink) activeLink.classList.add("active");

      this.updateYearSelectorVisibility(sectionId);
      setTimeout(() => this.initializeSectionContent(sectionId), 100);
    },

    updateYearSelectorVisibility(sectionId) {
      const yearSelector = document.querySelector(".year-selector-container");
      if (!yearSelector) return;

      yearSelector.hidden = !YEAR_FILTERABLE_SECTIONS.includes(sectionId);
    },

    async loadAuthorSelector() {
      const selector = document.getElementById("authorSelector");
      if (!selector || selector.options.length > 1) return;

      try {
        const minPubs = 1;
        const authors = await API.getAuthorsList(minPubs);

        this.renderAuthorOptions(authors);
      } catch (error) {
        if (error && error.code === "STALE_REQUEST") return;
        console.error("Error loading authors list:", error);
      }
    },

    renderAuthorOptions(authors, search = "") {
      const selector = document.getElementById("authorSelector");
      const normalize = (text) =>
        text
          .normalize("NFD")
          .replace(/\p{M}/gu, "")
          .toLowerCase();
      const words = normalize(search).split(/\s+/).filter(Boolean);

      const options = [new Option(i18n.selectAuthorPlaceholder, "")];
      authors.forEach((author) => {
        const affiliation = author.affiliation
          ? ` (${author.affiliation})`
          : "";
        const text = `${author.name}${affiliation} - ${author.publicationCount} pub.`;
        const searchable = normalize(text);
        if (
          author.key === state.author ||
          words.every((word) => searchable.includes(word))
        ) {
          options.push(new Option(text, author.key));
        }
      });

      selector.replaceChildren(...options);
      selector.value = state.author || "";
      selector.size = words.length ? Math.min(Math.max(options.length, 2), 8) : 1;
    },

    activeSection: null,
    pollTimer: null,
    pollCount: 0,

    schedulePoll(sectionId) {
      if (sectionId !== this.activeSection) return;
      clearTimeout(this.pollTimer);
      if (!API.isComputing || this.pollCount >= MAX_POLLS) return;

      const delay = Math.min(3000 * 1.15 ** this.pollCount, 15000);
      this.pollTimer = setTimeout(() => {
        const section = document.getElementById(sectionId);
        if (!section || section.hidden) return;
        if (document.hidden) {
          this.schedulePoll(sectionId);
          return;
        }
        this.pollCount++;
        this.initializeSectionContent(sectionId, true);
      }, delay);
    },

    async loadInSection(sectionId, load, isPoll = false) {
      clearTimeout(this.pollTimer);
      this.activeSection = sectionId;
      if (!isPoll) this.pollCount = 0;
      API.isComputing = false;

      const section = document.getElementById(sectionId);
      const stopLoading = isPoll ? () => {} : Utils.startLoading();
      Utils.clearSectionError(section);

      try {
        await load();
        Utils.limitTables(section);
      } catch (error) {
        if (error && error.code === "STALE_REQUEST") return;
        console.error(`Error loading ${sectionId}:`, error);
        if (isPoll) {
          API.isComputing = true;
        } else {
          Utils.showSectionError(section, () =>
            this.initializeSectionContent(sectionId),
          );
        }
      } finally {
        stopLoading();
        this.schedulePoll(sectionId);
      }
    },

    initializeSectionContent(sectionId, isPoll = false) {
      const load = async () => {
        const year = state.year || null;

        const handlers = {
          "monthly-trends": async () => {
            await API.getMonthlyStats(year);
            Charts.initializeMonthlyChart();
          },
          "annual-trends": async () => {
            await API.getAnnualStats();
            Charts.initializeAnnualChart();
          },
          "geographic-distribution": async () => {
            await API.getCountryData();
            Maps.initializeWorldMap();
            Maps.renderGeographicTable();
          },
          "general-views": async () => {
            await Tables.renderTopViewedArticles();
          },
          "general-issues": async () => {
            await API.getIssueStats(year);
            Charts.initializeIssueChart();
            Tables.renderIssueTable();
          },
          "general-languages": async () => {
            const sel = document.getElementById("languageIssueFilter");
            const issueId = sel && sel.value ? parseInt(sel.value, 10) : null;
            await API.getLanguageStats(issueId);
            Charts.initializeLanguageChart();
            Tables.renderLanguageTable();
          },
          "language-trends": async () => {
            await API.getLanguageTrends();
            Charts.initializeLanguageTrendsChart();
            Tables.renderLanguageTrendsSummary();
          },
          "general-sections": async () => {
            await API.getSectionStats(year);
            Charts.initializeSectionChart();
            Tables.renderSectionTable();
          },
          "general-downloads": async () => {
            await Tables.renderTopDownloadedArticles();
          },
          "recent-downloads": async () => {
            await API.getRecentDownloaded();
            Tables.renderRecentTopDownloaded();
          },
          "recent-views": async () => {
            await API.getRecentViewed();
            Tables.renderRecentTopViewed();
          },
          "editorial-submissions": async () => {
            await API.getEditorialStats(year);
            Charts.initializeEditorialChart();
            Tables.renderEditorialSummary();
          },
          "editorial-annual": async () => {
            await API.getEditorialAnnual();
            Charts.initializeEditorialAnnualChart();
            Tables.renderEditorialAnnualSummary();
          },
          "authors-by-country": async () => {
            await API.getAuthorsByCountry();
            Maps.initializeAuthorsWorldMap();
            Tables.renderAuthorsByCountryTable();
          },
          "authors-by-institution": async () => {
            await API.getAuthorsByInstitution();
            Charts.initializeInstitutionChart();
            Tables.renderInstitutionTable();
          },
          "reviewers-by-country": async () => {
            await API.getReviewersByCountry();
            Maps.initializeReviewersWorldMap();
            Tables.renderReviewersByCountryTable();
          },
          "reviewers-by-institution": async () => {
            await API.getReviewersByInstitution();
            Charts.initializeReviewerInstitutionChart();
            Tables.renderReviewerInstitutionTable();
          },
          "reviewer-list": async () => {
            const sel = document.getElementById("reviewerListYearFilter");
            if (sel && !sel.dataset.initialized) {
              const prevYear = String(new Date().getFullYear() - 1);
              if ([...sel.options].some((o) => o.value === prevYear))
                sel.value = prevYear;
              sel.dataset.initialized = "1";
            }
            const listYear = sel?.value || null;
            const title = document.getElementById("reviewerListCardTitle");
            if (title) {
              title.textContent = listYear
                ? `${i18n.reviewerListCardTitle} ${listYear}`
                : i18n.reviewerListCardTitle;
            }
            await API.getReviewerList(listYear || null);
            Tables.renderReviewerListTable();
          },
          "first-decision-stats": async () => {
            await API.getFirstDecisionStats(year);
            Tables.renderFirstDecisionSummary();
            Tables.renderFirstDecisionTable();
          },
          "acceptance-publication-stats": async () => {
            await API.getAcceptancePublicationStats(year);
            Tables.renderAcceptancePublicationSummary();
            Tables.renderAcceptancePublicationTable();
          },
          "rejection-rate": async () => {
            await API.getEditorialAnnual();
            Charts.initializeRejectionRateChart();
            Charts.renderRejectionRateSummary();
            Charts.renderRejectionRateTable();
          },
          "author-individual-stats": async () => {
            await this.loadAuthorSelector();
            if (state.author) {
              const y = state.year || null;
              AuthorStats.renderAll(
                await API.getAuthorStats(state.author, y),
              );
            } else {
              AuthorStats.showNoData();
            }
          },
          "top-cited": async () => {
            await Impact.renderTopCited();
          },
          "citation-evolution": async () => {
            const sel = document.getElementById("citedArticlesYearFilter");
            if (sel) {
              sel.value = Impact.citedArticlesYear || "all";
            }
            await Impact.renderCitationEvolution();
          },
          "open-access-stats": async () => {
            await Impact.renderOpenAccessStats();
          },
          "thematic-profile": async () => {
            await Impact.renderThematicProfile();
          },
          "citations-map": async () => {
            await Maps.initializeCitationsMap();
          },
          "citing-journals": async () => {
            await Impact.renderCitingJournals();
          },
        };

        if (handlers[sectionId]) {
          await handlers[sectionId]();
        }

        Export.initializeExportButtons();
      };

      return this.loadInSection(sectionId, load, isPoll);
    },

    updateSectionTitles(year) {
      const yearText = year ? ` (${year})` : "";
      const titles = {
        "monthly-trends": `${i18n.monthlyOverview}${yearText}`,
        "general-downloads": `${i18n.mostDownloadedArticles}${yearText}`,
        "general-views": `${i18n.mostViewedArticles}${yearText}`,
        "general-issues": `${i18n.downloadsByIssue}${yearText}`,
        "general-sections": `${i18n.downloadsBySection}${yearText}`,
        "editorial-submissions": `${i18n.submissionsOverview}${yearText}`,
        "acceptance-publication-stats": `${i18n.acceptancePublicationStats}${yearText}`,
        "first-decision-stats": `${i18n.firstDecisionStats}${yearText}`,
      };

      Object.keys(titles).forEach((id) => {
        const section = document.getElementById(id);
        if (section) {
          const title = section.querySelector(".content-title");
          if (title) title.textContent = titles[id];
        }
      });

      const issueTable = document.querySelector(
        "#general-issues .stats-card:nth-child(2) .card-title",
      );
      if (issueTable) {
        issueTable.textContent = `${i18n.downloadsByIssue}${yearText}`;
      }
    },
  };

  const DataManager = {
    changeYear(year, updateHistory = true) {
      state.year = year;
      API.invalidateInflight();
      API.clearYearDependentCache();
      API.clearAuthorCache();
      Navigation.updateSectionTitles(year);

      if (updateHistory) {
        const newUrl = new URL(window.location.href);
        if (year) {
          newUrl.searchParams.set("year", year);
        } else {
          newUrl.searchParams.delete("year");
        }
        window.history.pushState({ year: year }, "", newUrl.toString());
      }

      const current = document.querySelector(".content-section:not([hidden])");
      if (current) {
        Navigation.initializeSectionContent(current.id);
      }
    },
  };

  PS.Navigation = Navigation;
  PS.DataManager = DataManager;

  const Actions = {
    changeYear(year) {
      DataManager.changeYear(year);
    },

    changeAuthor(authorKey) {
      state.author = authorKey || null;
      API.invalidateInflight();
      API.clearAuthorCache();

      const search = document.getElementById("authorSearch");
      if (search) search.value = "";
      if (statsData.authorsList) {
        Navigation.renderAuthorOptions(statsData.authorsList);
      }

      Navigation.initializeSectionContent("author-individual-stats");
    },

    searchAuthor(text) {
      if (statsData.authorsList) {
        Navigation.renderAuthorOptions(statsData.authorsList, text);
      }
    },

    updateIssueChart(limit) {
      Charts.issueChartLimit = limit;
      Charts.initializeIssueChart();
    },

    updateJournalsChart(limit) {
      Impact.journalsChartLimit = limit === "all" ? null : Number(limit);
      if (Impact.citingJournalsOriginalData) {
        const filteredData = Impact.filterCitingJournalsByCitationYear(
          Impact.citingJournalsSelectedYear,
        );
        Impact.renderCitingJournalsChart(filteredData);
      }
    },

    updateThematicChart(limit) {
      Impact.thematicChartLimit = limit === "all" ? null : Number(limit);
      if (statsData.thematicProfile) {
        Impact.renderThematicChart(statsData.thematicProfile.topics || []);
      }
    },

    filterLanguagesByIssue() {
      API.invalidateInflight();
      Navigation.initializeSectionContent("general-languages");
    },

    filterReviewerListByYear() {
      statsData.reviewerList = null;
      API.invalidateInflight();
      Navigation.initializeSectionContent("reviewer-list");
    },

    filterCitedArticlesByYear(year) {
      Impact.citedArticlesYear = year && year !== "all" ? year : null;
      API.invalidateInflight();
      Navigation.loadInSection("citation-evolution", () =>
        Impact.renderCitedArticlesTable(),
      );
    },

    filterCitingJournalsByYear(year) {
      Impact.citingJournalsSelectedYear = year;
      if (Impact.citingJournalsOriginalData) {
        const filteredData = Impact.filterCitingJournalsByCitationYear(year);
        Impact.renderCitingJournalsChart(filteredData);
        Impact.renderCitingJournalsTable(filteredData);
        Utils.limitTables(document.getElementById("citing-journals"));
      }
    },
  };

  function bindEvents(page) {
    page.addEventListener("click", (event) => {
      const target = event.target.closest(
        "[data-toggle-section], .menu-link[data-section], [data-reset-zoom]",
      );
      if (!target) return;

      const { toggleSection, section, resetZoom } = target.dataset;
      if (toggleSection) Navigation.toggleSection(toggleSection);
      else if (section) Navigation.showSection(section);
      else Charts.resetZoom(resetZoom);
    });

    const runAction = (event) => {
      const { action } = event.target.dataset;
      const expected = event.target.tagName === "SELECT" ? "change" : "input";
      if (action && event.type === expected) {
        Actions[action](event.target.value);
      }
    };
    page.addEventListener("change", runAction);
    page.addEventListener("input", runAction);
  }

  window.addEventListener("popstate", function (event) {
    if (event.state && event.state.year !== undefined) {
      const yearSelector = document.getElementById("yearSelector");
      if (yearSelector) {
        yearSelector.value = event.state.year || "";
        DataManager.changeYear(event.state.year, false);
      }
    }
  });

  document.addEventListener("DOMContentLoaded", function () {
    bindEvents(document.querySelector(".page_statistics"));

    document.querySelectorAll(".sidebar-section").forEach((section) => {
      const content = section.querySelector(".section-content");
      const toggle = section.querySelector(".section-toggle");
      if (
        toggle &&
        content &&
        content.classList.contains("section-collapsed")
      ) {
        toggle.style.transform = "rotate(-90deg)";
      }
    });

    document.querySelectorAll(".menu-link[data-section]").forEach((link) => {
      if (!config.enabledSubsections.includes(link.dataset.section)) {
        link.closest(".menu-item").classList.add("ps-item-disabled");
      }
    });

    document
      .querySelectorAll(".sidebar-section[data-group]")
      .forEach((group) => {
        const total = group.querySelectorAll(".menu-item").length;
        const hidden = group.querySelectorAll(
          ".menu-item.ps-item-disabled",
        ).length;
        if (total > 0 && total === hidden) {
          group.classList.add("ps-group-disabled");
        }
      });

    const firstLink = document.querySelector(
      ".sidebar-section:not(.ps-group-disabled) .menu-item:not(.ps-item-disabled) .menu-link",
    );
    if (firstLink) firstLink.classList.add("active");

    const yearSelector = document.getElementById("yearSelector");
    if (yearSelector) yearSelector.value = state.year || "";
    window.history.replaceState({ year: state.year || "" }, "");

    Navigation.showSection(config.defaultSection || "monthly-trends");

    setTimeout(() => {
      Export.initializeExportButtons();
    }, 500);
  });
})();
