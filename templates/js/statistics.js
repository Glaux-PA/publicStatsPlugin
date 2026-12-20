/**
 * Public Statistics Plugin - Orchestrator.
 *
 * Wires navigation, year changes, and page initialisation. All feature
 * modules live in sibling files and attach themselves to window.PublicStats:
 *
 *   statistics-helpers.js  (escapeHtml, Utils, ChartInstances, ChartConfig,
 *                           YEAR_FILTERABLE_SECTIONS on window.PublicStatsHelpers)
 *   statistics-api.js      (PS.API, PS.Export)
 *   statistics-charts.js   (PS.Charts)
 *   statistics-tables.js   (PS.Tables)
 *   statistics-maps.js     (PS.Maps)
 *   statistics-impact.js   (PS.AuthorStats, PS.Impact)
 *
 * Globals it reads (defined in publicStats.tpl before this script loads):
 *   statsData, selectedYear, selectedAuthor, i18n,
 *   window.enabledSubsections, window.defaultSection
 */
(function () {
  "use strict";

  const { Utils, YEAR_FILTERABLE_SECTIONS } = window.PublicStatsHelpers;
  const PS = window.PublicStats || {};
  const { API, Export, Charts, Tables, Maps, AuthorStats, Impact } = PS;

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
        section.style.display = "none";
      });

      document.querySelectorAll(".menu-link").forEach((link) => {
        link.classList.remove("active");
      });

      const targetSection = document.getElementById(sectionId);
      if (targetSection) targetSection.style.display = "block";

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

      if (YEAR_FILTERABLE_SECTIONS.includes(sectionId)) {
        yearSelector.style.display = "block";
        yearSelector.style.opacity = "1";
      } else {
        yearSelector.style.display = "none";
      }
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
          author.key === selectedAuthor ||
          words.every((word) => searchable.includes(word))
        ) {
          options.push(new Option(text, author.key));
        }
      });

      selector.replaceChildren(...options);
      selector.value = selectedAuthor || "";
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
        if (!section || section.style.display === "none") return;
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
        const year = selectedYear || null;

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
            if (selectedAuthor) {
              const y = selectedYear || null;
              AuthorStats.renderAll(
                await API.getAuthorStats(selectedAuthor, y),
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
      selectedYear = year;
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

      const current = document.querySelector(
        '.content-section[style*="display: block"]',
      );
      if (current) {
        Navigation.initializeSectionContent(current.id);
      }
    },
  };

  PS.Navigation = Navigation;
  PS.DataManager = DataManager;

  window.toggleSection = function (sectionId) {
    Navigation.toggleSection(sectionId);
  };

  window.showSection = function (sectionId) {
    Navigation.showSection(sectionId);
  };

  window.changeYear = function (year) {
    DataManager.changeYear(year);
  };

  window.resetChartZoom = function (chartId) {
    Charts.resetZoom(chartId);
  };

  window.initializeSectionContent = function (sectionId) {
    Navigation.initializeSectionContent(sectionId);
  };

  window.showNoDataMessage = function (containerId, message) {
    Utils.showNoDataMessage(containerId, message);
  };

  window.changeAuthor = function (authorKey) {
    selectedAuthor = authorKey || null;
    API.invalidateInflight();
    API.clearAuthorCache();

    const search = document.getElementById("authorSearch");
    if (search) search.value = "";
    if (statsData.authorsList) {
      Navigation.renderAuthorOptions(statsData.authorsList);
    }

    Navigation.initializeSectionContent("author-individual-stats");
  };

  window.searchAuthor = function (text) {
    if (statsData.authorsList) {
      Navigation.renderAuthorOptions(statsData.authorsList, text);
    }
  };

  window.updateIssueChart = function (limit) {
    Charts.issueChartLimit = limit;
    Charts.initializeIssueChart();
  };

  window.updateJournalsChart = function (limit) {
    Impact.journalsChartLimit = limit;
    if (Impact.citingJournalsOriginalData) {
      const filteredData = Impact.filterCitingJournalsByCitationYear(
        Impact.citingJournalsSelectedYear,
      );
      Impact.renderCitingJournalsChart(filteredData);
    }
  };

  window.filterLanguagesByIssue = function () {
    API.invalidateInflight();
    Navigation.initializeSectionContent("general-languages");
  };

  window.filterReviewerListByYear = function () {
    statsData.reviewerList = null;
    API.invalidateInflight();
    Navigation.initializeSectionContent("reviewer-list");
  };

  window.filterCitedArticlesByYear = function (year) {
    Impact.citedArticlesYear = year && year !== "all" ? year : null;
    API.invalidateInflight();
    Navigation.loadInSection("citation-evolution", () =>
      Impact.renderCitedArticlesTable(),
    );
  };

  window.filterCitingJournalsByYear = function (year) {
    Impact.citingJournalsSelectedYear = year;
    if (Impact.citingJournalsOriginalData) {
      const filteredData = Impact.filterCitingJournalsByCitationYear(year);
      Impact.renderCitingJournalsChart(filteredData);
      Impact.renderCitingJournalsTable(filteredData);
      Utils.limitTables(document.getElementById("citing-journals"));
    }
  };

  window.toggleJournalArticles = function (index) {
    const detailRow = document.getElementById(`journal-articles-${index}`);
    const expandIcon = document.getElementById(`expand-icon-${index}`);

    if (detailRow && expandIcon) {
      if (detailRow.style.display === "none") {
        detailRow.style.display = "table-row";
        expandIcon.innerHTML = '<i class="fa-solid fa-chevron-down"></i>';
      } else {
        detailRow.style.display = "none";
        expandIcon.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
      }
    }
  };

  window.updateSectionChart = function (limit) {
    Charts.sectionChartLimit = limit;
    Charts.initializeSectionChart();
  };

  window.updateThematicChart = function (limit) {
    Impact.thematicChartLimit = limit;
    if (statsData.thematicProfile) {
      Impact.renderThematicChart(statsData.thematicProfile.topics || []);
    }
  };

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

    const enabledSubs = Array.isArray(window.enabledSubsections)
      ? window.enabledSubsections
      : null;

    if (enabledSubs) {
      document.querySelectorAll(".menu-link[data-section]").forEach((link) => {
        if (!enabledSubs.includes(link.dataset.section)) {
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
    }

    const firstLink = document.querySelector(
      ".sidebar-section:not(.ps-group-disabled) .menu-item:not(.ps-item-disabled) .menu-link",
    );
    if (firstLink) firstLink.classList.add("active");

    const yearSelector = document.getElementById("yearSelector");
    if (yearSelector) yearSelector.value = selectedYear || "";
    window.history.replaceState({ year: selectedYear || "" }, "");

    const start =
      typeof window.defaultSection === "string" && window.defaultSection
        ? window.defaultSection
        : "monthly-trends";
    Navigation.showSection(start);

    setTimeout(() => {
      Export.initializeExportButtons();
    }, 500);
  });
})();
