/**
 * Public Statistics - Leaflet map renderers.
 *
 * Registers window.PublicStats.Maps. Depends on Leaflet (global L),
 * window.PublicStatsHelpers (escapeHtml, Utils, ChartInstances) and
 * window.PublicStats.API (for the citations map).
 */
(function () {
  "use strict";

  const { escapeHtml, Utils, ChartInstances } = window.PublicStatsHelpers;
  const PS = (window.PublicStats = window.PublicStats || {});

  const Maps = {
    getCountryCoordinates(code) {
      const coords = {
        US: [39.8283, -98.5795],
        ES: [40.4637, -3.7492],
        MX: [23.6345, -102.5528],
        AR: [-38.4161, -63.6167],
        CO: [4.5709, -74.2973],
        CL: [-35.6751, -71.543],
        PE: [-9.19, -75.0152],
        BR: [-14.235, -51.9253],
        CA: [56.1304, -106.3468],
        GB: [55.3781, -3.436],
        DE: [51.1657, 10.4515],
        FR: [46.6034, 1.8883],
        IT: [41.8719, 12.5674],
        PT: [39.3999, -8.2245],
        NL: [52.1326, 5.2913],
        BE: [50.5039, 4.4699],
        AU: [-25.2744, 133.7751],
        JP: [36.2048, 138.2529],
        CN: [35.8617, 104.1954],
        IN: [20.5937, 78.9629],
        RU: [61.524, 105.3188],
        ZA: [-30.5595, 22.9375],
        TR: [38.9637, 35.2433],
        GR: [39.0742, 21.8243],
        PL: [51.9194, 19.1451],
        SE: [60.1282, 18.6435],
        NO: [60.472, 8.4689],
        DK: [56.2639, 9.5018],
        FI: [61.9241, 25.7482],
        CH: [46.8182, 8.2275],
        AT: [47.5162, 14.5501],
        CZ: [49.8175, 15.473],
        HU: [47.1625, 19.5033],
        RO: [45.9432, 24.9668],
        BG: [42.7339, 25.4858],
        HR: [45.1, 15.2],
        RS: [44.0165, 21.0059],
        UA: [48.3794, 31.1656],
        BY: [53.7098, 27.9534],
        LT: [55.1694, 23.8813],
        LV: [56.8796, 24.6032],
        EE: [58.5953, 25.0136],
        SI: [46.1512, 14.9955],
        SK: [48.669, 19.699],
        IE: [53.4129, -8.2439],
        IS: [64.9631, -19.0208],
        MT: [35.9375, 14.3754],
        CY: [35.1264, 33.4299],
        IL: [31.0461, 34.8516],
        EG: [26.0975, 30.0444],
        MA: [31.7917, -7.0926],
        DZ: [28.0339, 1.6596],
        TN: [33.8869, 9.5375],
        LY: [26.3351, 17.2283],
        NG: [9.082, 8.6753],
        KE: [-0.0236, 37.9062],
        GH: [7.9465, -1.0232],
        KR: [35.9078, 127.7669],
        TH: [15.87, 100.9925],
        VN: [14.0583, 108.2772],
        PH: [12.8797, 121.774],
        ID: [-0.7893, 113.9213],
        MY: [4.2105, 101.9758],
        SG: [1.3521, 103.8198],
        NZ: [-40.9006, 174.886],
        EC: [-1.8312, -78.1834],
        VE: [6.4238, -66.5897],
        UY: [-32.5228, -55.7658],
        PY: [-23.4425, -58.4438],
        BO: [-16.2902, -63.5887],
        CR: [9.7489, -83.7534],
        PA: [8.538, -80.7821],
        GT: [15.7835, -90.2308],
        HN: [15.2, -86.2419],
        NI: [12.2658, -85.2072],
        SV: [13.7942, -88.8965],
        DO: [18.7357, -70.1627],
        CU: [21.5218, -77.7812],
        JM: [18.1096, -77.2975],
        HT: [18.9712, -72.2852],
        PR: [18.2208, -66.5901],
        AD: [42.5063, 1.5218],
        AE: [23.4241, 53.8478],
        AF: [33.9391, 67.71],
        AG: [17.0608, -61.7964],
        AI: [18.2206, -63.0686],
        AL: [41.1533, 20.1683],
        AM: [40.0691, 45.0382],
        AO: [-11.2027, 17.8739],
        AQ: [-75.251, -0.0714],
        AS: [-14.271, -170.1322],
        AW: [12.5211, -69.9683],
        AX: [60.1785, 19.9156],
        AZ: [40.1431, 47.5769],
        BA: [43.9159, 17.6791],
        BB: [13.1939, -59.5432],
        BD: [23.685, 90.3563],
        BF: [12.2383, -1.5616],
        BH: [25.9304, 50.6378],
        BI: [-3.3731, 29.9189],
        BJ: [9.3077, 2.3158],
        BL: [17.9, -62.8333],
        BM: [32.3078, -64.7505],
        BN: [4.5353, 114.7277],
        BQ: [12.1784, -68.2385],
        BS: [25.0343, -77.3963],
        BT: [27.5142, 90.4336],
        BV: [-54.4232, 3.4132],
        BW: [-22.3285, 24.6849],
        BZ: [17.1899, -88.4976],
        CC: [-12.1642, 96.871],
        CD: [-4.0383, 21.7587],
        CF: [6.6111, 20.9394],
        CG: [-0.228, 15.8277],
        CI: [7.54, -5.5471],
        CK: [-21.2367, -159.7777],
        CM: [7.3697, 12.3547],
        CV: [16.0021, -24.0132],
        CW: [12.1696, -68.99],
        CX: [-10.4475, 105.6904],
        DJ: [11.8251, 42.5903],
        DM: [15.415, -61.371],
        EH: [24.2155, -12.8858],
        ER: [15.1794, 39.7823],
        ET: [9.145, 40.4897],
        FJ: [-16.5782, 179.4144],
        FK: [-51.7963, -59.5236],
        FM: [7.4256, 150.5508],
        FO: [61.8926, -6.9118],
        GA: [-0.8037, 11.6094],
        GD: [12.2628, -61.6042],
        GE: [42.3154, 43.3569],
        GF: [3.9339, -53.1258],
        GG: [49.4657, -2.5853],
        GI: [36.1377, -5.3454],
        GL: [71.7069, -42.6043],
        GM: [13.4432, -15.3101],
        GN: [9.9456, -9.6966],
        GP: [16.9959, -62.0676],
        GQ: [1.6508, 10.2679],
        GS: [-54.4296, -36.5879],
        GU: [13.4443, 144.7937],
        GW: [11.8037, -15.1804],
        GY: [4.8604, -58.9302],
        HK: [22.3193, 114.1694],
        HM: [-53.0818, 73.5042],
        IM: [54.2361, -4.5481],
        IO: [-6.3432, 71.8765],
        IQ: [33.2232, 43.6793],
        IR: [32.4279, 53.688],
        JE: [49.2144, -2.1313],
        JO: [30.5852, 36.2384],
        KG: [41.2044, 74.7661],
        KH: [12.5657, 104.991],
        KI: [1.8709, -157.363],
        KM: [-11.875, 43.8722],
        KN: [17.3578, -62.783],
        KP: [40.3399, 127.5101],
        KW: [29.3117, 47.4818],
        KY: [19.3133, -81.2546],
        KZ: [48.0196, 66.9237],
        LA: [19.8563, 102.4955],
        LB: [33.8547, 35.8623],
        LC: [13.9094, -60.9789],
        LI: [47.166, 9.5554],
        LK: [7.8731, 80.7718],
        LR: [6.4281, -9.4295],
        LS: [-29.61, 28.2336],
        LU: [49.8153, 6.1296],
        MC: [43.7384, 7.4246],
        MD: [47.4116, 28.3699],
        ME: [42.7087, 19.3744],
        MF: [18.0708, -63.0501],
        MG: [-18.7669, 46.8691],
        MH: [7.1315, 171.1845],
        MK: [41.6086, 21.7453],
        ML: [17.5707, -3.9962],
        MM: [21.9162, 95.956],
        MN: [46.8625, 103.8467],
        MO: [22.1987, 113.5439],
        MP: [15.0979, 145.6739],
        MQ: [14.6415, -61.0242],
        MR: [21.0079, -10.9408],
        MS: [16.7425, -62.1874],
        MU: [-20.3484, 57.5522],
        MV: [3.2028, 73.2207],
        MW: [-13.2543, 34.3015],
        MZ: [-18.6657, 35.5296],
        NA: [-22.9576, 18.4904],
        NC: [-20.9043, 165.618],
        NE: [17.6078, 8.0817],
        NF: [-29.0408, 167.9547],
        NP: [28.3949, 84.124],
        NR: [-0.5228, 166.9315],
        NU: [-19.0544, -169.8672],
        OM: [21.4735, 55.9754],
        PF: [-17.6797, -149.4068],
        PG: [-6.315, 143.9555],
        PK: [30.3753, 69.3451],
        PM: [46.8852, -56.3159],
        PN: [-24.3768, -128.3242],
        PS: [31.9522, 35.2332],
        PW: [7.515, 134.5825],
        QA: [25.3548, 51.1839],
        RE: [-21.1151, 55.5364],
        RW: [-1.9403, 29.8739],
        SA: [23.8859, 45.0792],
        SB: [-9.6457, 160.1562],
        SC: [-4.6796, 55.492],
        SD: [12.8628, 30.2176],
        SH: [-15.965, -5.7089],
        SJ: [77.5536, 23.6703],
        SL: [8.4606, -11.7799],
        SM: [43.9424, 12.4578],
        SN: [14.4974, -14.4524],
        SO: [5.1521, 46.1996],
        SR: [3.9193, -56.0278],
        SS: [6.877, 31.307],
        ST: [0.1864, 6.6131],
        SX: [18.0425, -63.0548],
        SY: [34.8021, 38.9968],
        SZ: [-26.5225, 31.4659],
        TC: [21.694, -71.7979],
        TD: [15.4542, 18.7322],
        TF: [-49.2804, 69.3486],
        TG: [8.6195, 0.8248],
        TJ: [38.861, 71.2761],
        TK: [-8.9674, -171.8559],
        TL: [-8.8742, 125.7275],
        TM: [38.9697, 59.5563],
        TO: [-21.179, -175.1982],
        TT: [10.6918, -61.2225],
        TV: [-7.1095, 177.6493],
        TW: [23.6978, 120.9605],
        TZ: [-6.369, 34.8888],
        UG: [1.3733, 32.2903],
        UM: [19.2823, 166.647],
        UZ: [41.3775, 64.5853],
        VA: [41.9029, 12.4534],
        VC: [12.9843, -61.2872],
        VG: [18.4207, -64.64],
        VI: [18.3358, -64.8963],
        VU: [-15.3767, 166.9592],
        WF: [-13.7688, -177.1561],
        WS: [-13.759, -172.1046],
        XK: [42.6026, 20.903],
        YE: [15.5527, 48.5164],
        YT: [-12.8275, 45.1662],
        ZM: [-13.1339, 27.8493],
        ZW: [-19.0154, 29.1549],
      };
      return coords[code] || null;
    },

    initializeWorldMap() {
      const container = document.getElementById("worldMap");
      if (!container || typeof L === "undefined") return;

      if (!statsData.countryData || statsData.countryData.length === 0) {
        Utils.showNoDataMessage("worldMap", i18n.noGeographicData);
        return;
      }

      if (ChartInstances.worldMap) ChartInstances.worldMap.remove();

      ChartInstances.worldMap = L.map("worldMap", { center: [20, 0], zoom: 2 });

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap contributors",
      }).addTo(ChartInstances.worldMap);

      const maxAccess = Math.max(
        ...statsData.countryData.map((c) => c.total_access),
      );

      statsData.countryData.forEach((country) => {
        const coords = this.getCountryCoordinates(country.country_code);
        if (coords) {
          const size = (country.total_access / maxAccess) * 17 + 8;
          const color =
            country.total_access >= 1000
              ? "#ff6b6b"
              : country.total_access >= 500
                ? "#4ecdc4"
                : country.total_access >= 100
                  ? "#45b7d1"
                  : "#96ceb4";

          const marker = L.circleMarker(coords, {
            radius: size,
            fillColor: color,
            color: "#fff",
            weight: 2,
            opacity: 1,
            fillOpacity: 0.7,
          });

          marker.bindPopup(`
                        <div class="ps-map-tooltip">
                            <h3 class="ps-map-tooltip-title">${escapeHtml(
                              country.country_name,
                            )}</h3>
                            <div class="ps-map-tooltip-value">${country.total_access.toLocaleString()}</div>
                            <div class="ps-map-tooltip-label">${
                              i18n.totalAccesses
                            }</div>
                        </div>
                    `);

          marker.addTo(ChartInstances.worldMap);
        }
      });
    },

    renderGeographicTable() {
      const tbody = document.getElementById("geographicTableBody");
      if (!tbody) return;

      if (!statsData.countryData || statsData.countryData.length === 0) {
        tbody.innerHTML = `<tr><td colspan="3" class="ps-empty-message">${i18n.noGeographicData}</td></tr>`;
        return;
      }

      tbody.innerHTML = "";
      const top20 = statsData.countryData.slice(0, 20);

      top20.forEach((country, index) => {
        const row = tbody.insertRow();
        row.insertCell(0).textContent = index + 1;
        row.insertCell(1).textContent = country.country_name;

        const countCell = row.insertCell(2);
        countCell.textContent = country.total_access.toLocaleString();
        countCell.className = "ps-cell-bold-right";
      });
    },

    initializeAuthorsWorldMap() {
      const container = document.getElementById("authorsWorldMap");
      if (!container || typeof L === "undefined") return;

      if (
        !statsData.authorsByCountry ||
        statsData.authorsByCountry.length === 0
      ) {
        Utils.showNoDataMessage("authorsWorldMap", i18n.noAuthorsData);
        return;
      }

      if (ChartInstances.authorsMap) ChartInstances.authorsMap.remove();

      ChartInstances.authorsMap = L.map("authorsWorldMap", {
        center: [20, 0],
        zoom: 2,
      });

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap contributors",
      }).addTo(ChartInstances.authorsMap);

      const maxAuthors = Math.max(
        ...statsData.authorsByCountry.map((c) => c.total_count),
      );

      statsData.authorsByCountry.forEach((country) => {
        const coords = this.getCountryCoordinates(country.country_code);
        if (coords) {
          const size = (country.total_count / maxAuthors) * 17 + 8;
          const color =
            country.total_count >= 100
              ? "#8b2635"
              : country.total_count >= 50
                ? "#c74251"
                : country.total_count >= 20
                  ? "#e6677a"
                  : country.total_count >= 10
                    ? "#f096a6"
                    : "#f8c5cf";

          const marker = L.circleMarker(coords, {
            radius: size,
            fillColor: color,
            color: "#fff",
            weight: 2,
            opacity: 1,
            fillOpacity: 0.7,
          });

          marker.bindPopup(`
                        <div class="ps-map-tooltip">
                            <h3 class="ps-map-tooltip-title">${escapeHtml(
                              country.country_name,
                            )}</h3>
                            <div class="ps-map-tooltip-value">${country.total_count.toLocaleString()}</div>
                            <div class="ps-map-tooltip-label">${
                              i18n.totalAuthors
                            }</div>
                        </div>
                    `);

          marker.addTo(ChartInstances.authorsMap);
        }
      });
    },

    initializeReviewersWorldMap() {
      const container = document.getElementById("reviewersWorldMap");
      if (!container || typeof L === "undefined") return;

      if (
        !statsData.reviewersByCountry ||
        statsData.reviewersByCountry.length === 0
      ) {
        Utils.showNoDataMessage("reviewersWorldMap", i18n.noReviewersData);
        return;
      }

      if (ChartInstances.reviewersMap) ChartInstances.reviewersMap.remove();

      ChartInstances.reviewersMap = L.map("reviewersWorldMap", {
        center: [20, 0],
        zoom: 2,
      });

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap contributors",
      }).addTo(ChartInstances.reviewersMap);

      const maxReviewers = Math.max(
        ...statsData.reviewersByCountry.map((c) => c.total_count),
      );

      statsData.reviewersByCountry.forEach((country) => {
        const coords = this.getCountryCoordinates(country.country_code);
        if (coords) {
          const size = (country.total_count / maxReviewers) * 17 + 8;
          const color =
            country.total_count >= 100
              ? "#8b2635"
              : country.total_count >= 50
                ? "#c74251"
                : country.total_count >= 20
                  ? "#e6677a"
                  : country.total_count >= 10
                    ? "#f096a6"
                    : "#f8c5cf";

          const marker = L.circleMarker(coords, {
            radius: size,
            fillColor: color,
            color: "#fff",
            weight: 2,
            opacity: 1,
            fillOpacity: 0.7,
          });

          marker.bindPopup(`
                        <div class="ps-map-tooltip">
                            <h3 class="ps-map-tooltip-title">${escapeHtml(
                              country.country_name,
                            )}</h3>
                            <div class="ps-map-tooltip-value">${country.total_count.toLocaleString()}</div>
                            <div class="ps-map-tooltip-label">${
                              i18n.totalReviewers
                            }</div>
                        </div>
                    `);

          marker.addTo(ChartInstances.reviewersMap);
        }
      });
    },

    citationsMapInstance: null,

    async initializeCitationsMap() {
      Utils.showLoadingIndicator();
      try {
        const data = await PS.API.getCitationsByCountry();

        if (data && data.is_computing) {
          const base = i18n.computingPlaceholder;
          const p = data.progress;
          const msg =
            p && p.total
              ? `${base} ${parseInt(p.processed, 10) || 0}/${
                  parseInt(p.total, 10) || 0
                }`
              : base;
          document.getElementById("citationsMapTableBody").innerHTML =
            `<tr><td colspan="3" class="ps-empty-message">${msg}</td></tr>`;
          return;
        }

        if (!data || data.length === 0) {
          document.getElementById("citationsMapTableBody").innerHTML =
            `<tr><td colspan="3" class="ps-empty-message">${i18n.noCitationMapData}</td></tr>`;
          return;
        }

        this.renderCitationsMap(data);
        this.renderCitationsTable(data);
      } catch (error) {
        if (error && error.code === "STALE_REQUEST") return;
        console.error("Error loading citations map:", error);
        document.getElementById("citationsMapTableBody").innerHTML =
          `<tr><td colspan="3" class="ps-error-message">${i18n.errorLoading}</td></tr>`;
      } finally {
        Utils.hideLoadingIndicator();
      }
    },

    renderCitationsMap(data) {
      const container = document.getElementById("citationsMapContainer");
      if (!container) return;

      if (this.citationsMapInstance) {
        this.citationsMapInstance.remove();
      }

      const map = L.map("citationsMapContainer").setView([20, 0], 2);
      this.citationsMapInstance = map;

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap contributors",
        maxZoom: 18,
      }).addTo(map);

      const maxCitations = Math.max(...data.map((d) => d.citations_count));

      data.forEach((country) => {
        const coords = this.getCountryCoordinates(country.country_code);
        if (!coords) return;

        const size = (country.citations_count / maxCitations) * 17 + 8;

        const ratio = country.citations_count / maxCitations;
        const color =
          ratio >= 0.75
            ? "#ff6b6b"
            : ratio >= 0.5
              ? "#4ecdc4"
              : ratio >= 0.25
                ? "#45b7d1"
                : "#96ceb4";

        const marker = L.circleMarker(coords, {
          radius: size,
          fillColor: color,
          color: "#fff",
          weight: 2,
          opacity: 1,
          fillOpacity: 0.7,
        });

        marker.bindPopup(`
                    <div class="ps-map-tooltip">
                        <h3 class="ps-map-tooltip-title">${escapeHtml(
                          country.country_name,
                        )}</h3>
                        <div class="ps-map-tooltip-value">${country.citations_count.toLocaleString()}</div>
                        <div class="ps-map-tooltip-label">${
                          i18n.citationsFromCountry || "Citations"
                        }</div>
                    </div>
                `);

        marker.addTo(map);
      });
    },

    renderCitationsTable(data) {
      const tbody = document.getElementById("citationsMapTableBody");
      if (!tbody) return;

      tbody.innerHTML = "";
      const top20 = data.slice(0, 20);

      top20.forEach((country, index) => {
        const row = tbody.insertRow();
        row.insertCell(0).textContent = index + 1;
        row.insertCell(1).textContent = country.country_name;

        const countCell = row.insertCell(2);
        countCell.textContent = country.citations_count.toLocaleString();
        countCell.className = "ps-cell-bold-right";
      });
    },

    getHeatColor(normalized) {
      if (normalized < 0.33) {
        return `rgb(${Math.round(normalized * 3 * 255)}, ${Math.round(
          normalized * 3 * 255,
        )}, 255)`;
      } else if (normalized < 0.66) {
        const n = (normalized - 0.33) * 3;
        return `rgb(255, ${Math.round(255 * (1 - n))}, ${Math.round(
          255 * (1 - n),
        )})`;
      } else {
        return `rgb(255, 0, 0)`;
      }
    },
  };

  PS.Maps = Maps;
})();
