/**
 * Public Statistics - Shared helpers (escapeHtml, Utils, ChartInstances,
 * ChartConfig, YEAR_FILTERABLE_SECTIONS). Creates window.PublicStats from the
 * JSON configuration block in publicStats.tpl, so it has to load first.
 */
(function () {
  "use strict";

  const config = JSON.parse(
    document.getElementById("publicStatsConfig").textContent,
  );
  const { i18n, colors } = config;
  const locale = document.documentElement.lang || undefined;
  Chart.defaults.locale = locale;

  const HTML_ENTITIES = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;",
  };

  function escapeHtml(text) {
    return String(text ?? "").replace(
      /[&<>"']/g,
      (char) => HTML_ENTITIES[char],
    );
  }

  /**
   * Sections whose data is re-fetched when the user changes the year selector.
   * statistics.js checks this list to decide whether a section needs a refresh.
   */
  const YEAR_FILTERABLE_SECTIONS = [
    "monthly-trends",
    "general-downloads",
    "general-views",
    "general-issues",
    "general-sections",
    "editorial-submissions",
    "first-decision-stats",
    "acceptance-publication-stats",
    "author-individual-stats",
  ];

  /**
   * Shared registry of Leaflet maps, used to dispose the old map before
   * re-rendering.
   */
  const ChartInstances = {
    worldMap: null,
    authorsMap: null,
    reviewersMap: null,
  };

  const Utils = {
    showNoDataMessage(containerId, message) {
      const container = document.getElementById(containerId);
      if (!container) return;

      const html = `
                <div class="ps-empty-state">
                    <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="ps-empty-state-icon">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <p class="ps-empty-state-title">${i18n.noDataAvailable}</p>
                    <p class="ps-empty-state-desc">${
                      message || i18n.noDataMessage
                    }</p>
                </div>
            `;

      if (container instanceof HTMLCanvasElement) {
        this.showChartMessage(container, html);
      } else {
        container.innerHTML = html;
      }
    },

    clearChart(canvas) {
      const chart = Chart.getChart(canvas);
      if (chart) chart.destroy();
      canvas.parentElement.querySelector(".ps-chart-message")?.remove();
      canvas.hidden = false;
    },

    showChartMessage(canvas, html) {
      this.clearChart(canvas);
      canvas.hidden = true;
      const message = document.createElement("div");
      message.className = "ps-chart-message";
      message.innerHTML = html;
      canvas.parentElement.appendChild(message);
    },

    createChart(canvas, config) {
      this.clearChart(canvas);
      return new Chart(canvas.getContext("2d"), config);
    },

    showSectionError(section, onRetry) {
      if (!section) return;
      this.clearSectionError(section);

      const box = document.createElement("div");
      box.className = "ps-section-error";
      box.setAttribute("role", "alert");

      const text = document.createElement("p");
      text.textContent = i18n.errorLoading;

      const button = document.createElement("button");
      button.type = "button";
      button.className = "ps-text-btn";
      button.textContent = i18n.retry;
      button.addEventListener("click", onRetry);

      box.append(text, button);
      section.appendChild(box);
      section.classList.add("ps-section-failed");
    },

    clearSectionError(section) {
      if (!section) return;
      section.classList.remove("ps-section-failed");
      section.querySelector(".ps-section-error")?.remove();
    },

    limitTables(section) {
      if (!section) return;
      section.querySelectorAll("tbody[data-max-rows]").forEach((tbody) => {
        const perItem = Number(tbody.dataset.rowsPerItem || 1);
        const max = Number(tbody.dataset.maxRows) * perItem;
        const rows = [...tbody.rows];
        const container = tbody.closest(".table-container");

        container.parentElement.querySelector(".ps-show-all")?.remove();
        rows.forEach((row, i) => {
          row.classList.toggle("ps-row-hidden", i >= max);
        });
        if (rows.length <= max) return;

        const button = document.createElement("button");
        button.type = "button";
        button.className = "ps-text-btn ps-show-all";
        button.textContent = `${i18n.showAll} (${(rows.length / perItem).toLocaleString(locale)})`;
        button.addEventListener("click", () => {
          rows.forEach((row) => row.classList.remove("ps-row-hidden"));
          button.remove();
        });
        container.after(button);
      });
    },

    withAlpha(color, alpha) {
      if (color.startsWith("hsl(")) {
        return color.replace("hsl(", "hsla(").replace(")", `, ${alpha})`);
      }
      const [r, g, b] = this.hexToRgb(color);
      return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    },

    hexToRgb(hex) {
      return [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
    },

    isSimilarColor(a, b) {
      const [x, y] = [this.hexToRgb(a), this.hexToRgb(b)];
      return Math.hypot(...x.map((value, i) => value - y[i])) < 60;
    },

    renderColorIndicator(cell, color) {
      const indicator = document.createElement("span");
      indicator.className = "table-color-indicator";
      indicator.style.backgroundColor = color;
      cell.replaceChildren(indicator);
    },

    generateColors(count) {
      const palette = [
        "#36a2eb",
        "#ff6b6b",
        "#4ecdc4",
        "#45b7d1",
        "#96ceb4",
        "#feca57",
        "#ff6348",
        "#1dd1a1",
        "#5f27cd",
        "#48dbfb",
        "#ff9ff3",
        "#54a0ff",
        "#00d2d3",
      ];
      const base = [
        colors.primary,
        ...palette.filter(
          (color) => !this.isSimilarColor(color, colors.primary),
        ),
      ];
      if (count <= base.length) return base.slice(0, count);

      const result = [...base];
      const step = 360 / (count - base.length);
      for (let i = base.length; i < count; i++) {
        result.push(`hsl(${(step * (i - base.length)) % 360}, 70%, 60%)`);
      }
      return result;
    },

    loadingId: 0,

    startLoading() {
      const id = ++this.loadingId;
      const indicator = document.getElementById("loadingIndicator");
      if (indicator) indicator.hidden = false;

      return () => {
        if (id === this.loadingId && indicator) {
          indicator.hidden = true;
        }
      };
    },
  };

  /**
   * Base Chart.js option builders shared by most chart renderers.
   */
  const ChartConfig = {
    getLineChartOptions() {
      return {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          mode: "index",
          intersect: false,
        },
        plugins: {
          legend: {
            display: true,
            position: "top",
          },
          zoom: {
            zoom: {
              wheel: { enabled: true, speed: 0.1 },
              pinch: { enabled: true },
              drag: {
                enabled: true,
                backgroundColor: Utils.withAlpha(colors.primary, 0.1),
                borderColor: colors.primary,
                borderWidth: 1,
              },
              mode: "x",
            },

            limits: {
              x: { min: "original", max: "original" },
              y: { min: 0 },
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
          },
          y: {
            beginAtZero: true,
            grid: { color: "rgba(0,0,0,0.05)" },
            ticks: { precision: 0 },
          },
        },
      };
    },

    getPieChartOptions() {
      return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (context) {
                const value = context.parsed || 0;
                const total = context.dataset.data.reduce(
                  (a, b) => Number(a) + Number(b),
                  0,
                );
                const percentage =
                  total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                return `${
                  context.label
                }: ${value.toLocaleString(locale)} (${percentage}%)`;
              },
            },
          },
        },
      };
    },
  };

  window.PublicStats = {
    config,
    locale,
    i18n,
    colors,
    data: {},
    state: { year: config.selectedYear, author: null },
    escapeHtml,
    YEAR_FILTERABLE_SECTIONS,
    ChartInstances,
    Utils,
    ChartConfig,
  };
})();
