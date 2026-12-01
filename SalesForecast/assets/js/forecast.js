// =====================================================
// Forecast Dashboard Charts
// =====================================================

if (document.getElementById("forecastMonthlyChart")) {

  const ctx = document.getElementById("forecastMonthlyChart");

  new Chart(ctx, {
    type: "bar",

    data: {
      labels: typeof forecastMonthLabels !== "undefined" ? forecastMonthLabels : [],

      datasets: [
        {
          label: "Actual Sales",
          data: typeof forecastActualData !== "undefined" ? forecastActualData : [],
          backgroundColor: "#4F46E5",
          borderRadius: 6,
          barThickness: 14,
        },
        {
          label: "Forecast Sales",
          data: typeof forecastPredictedData !== "undefined" ? forecastPredictedData : [],
          backgroundColor: "#8B5CF6",
          borderRadius: 6,
          barThickness: 14,
        },
      ],
    },

    options: {
      responsive: true,
      maintainAspectRatio: false,

      plugins: {
        legend: {
          position: "top",
          align: "start",
          labels: {
            usePointStyle: true,
            pointStyle: "circle",
            boxWidth: 8,
            boxHeight: 8,
            padding: 20,
            color: "#374151",
            font: { family: "Poppins", size: 13, weight: "500" },
          },
        },
        tooltip: {
          backgroundColor: "#111827",
          titleColor: "#fff",
          bodyColor: "#fff",
          padding: 12,
        },
      },

      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            color: "#6B7280",
            callback: function (value) {
              return value >= 1000 ? value / 1000 + "K" : value;
            },
            font: { family: "Poppins", size: 12 },
          },
          grid: { color: "#EEF2F7", drawBorder: false },
          border: { display: false },
        },
        x: {
          ticks: { color: "#6B7280", font: { family: "Poppins", size: 12 } },
          grid: { display: false },
          border: { display: false },
        },
      },

      animation: { duration: 900, easing: "easeOutQuart" },
    },
  });
}

const forecastCenterText = {
  id: "forecastCenterText",

  afterDraw(chart) {
    const { ctx } = chart;

    const meta = chart.getDatasetMeta(0);

    if (!meta.data.length) return;

    const x = meta.data[0].x;
    const y = meta.data[0].y;

    ctx.save();

    ctx.textAlign = "center";

    ctx.fillStyle = "#6B7280";
    ctx.font = "500 16px Poppins";
    ctx.fillText("Total", x, y - 8);

    ctx.fillStyle = "#111827";
    ctx.font = "700 18px Poppins";
    ctx.fillText(typeof forecastCategoryTotal !== "undefined" ? forecastCategoryTotal : "Rs. 0", x, y + 18);

    ctx.restore();
  },
};

if (document.getElementById("forecastCategoryChart")) {

  const ctx2 = document.getElementById("forecastCategoryChart");

  new Chart(ctx2, {
    type: "doughnut",

    data: {
      labels: typeof forecastCategoryLabels !== "undefined" ? forecastCategoryLabels : [],
      datasets: [
        {
          data: typeof forecastCategoryData !== "undefined" ? forecastCategoryData : [],
          backgroundColor: ["#4F46E5", "#3B82F6", "#8B5CF6", "#F59E0B", "#14B8A6", "#EC4899"],
          borderWidth: 0,
          hoverOffset: 8,
        },
      ],
    },

    options: {
      responsive: true,
      maintainAspectRatio: false,
      radius: "90%",
      cutout: "70%",
      plugins: { legend: { display: false } },
    },

    plugins: [forecastCenterText],
  });
}

// =====================================================
// Forecast Details Chart
// =====================================================

if (document.getElementById("forecastDetailsChart")) {

  const ctx3 = document.getElementById("forecastDetailsChart");

  new Chart(ctx3, {
    type: "line",

    data: {
      labels: typeof detailsMonthLabels !== "undefined" ? detailsMonthLabels : [],

      datasets: [
        {
          label: "Actual Sales",
          data: typeof detailsActualData !== "undefined" ? detailsActualData : [],
          borderColor: "#4F46E5",
          backgroundColor: "#4F46E5",
          borderWidth: 3,
          fill: false,
          tension: 0.4,
          spanGaps: true,
          pointRadius: 3,
          pointHoverRadius: 6,
        },
        {
          label: "Forecast Sales",
          data: typeof detailsForecastData !== "undefined" ? detailsForecastData : [],
          borderColor: "#8B5CF6",
          backgroundColor: "#8B5CF6",
          borderWidth: 3,
          borderDash: [6, 6],
          fill: false,
          tension: 0.4,
          pointRadius: 3,
          pointHoverRadius: 6,
        },
      ],
    },

    options: {
      responsive: true,
      maintainAspectRatio: false,

      plugins: {
        legend: {
          position: "top",
          align: "start",
          labels: {
            usePointStyle: true,
            pointStyle: "circle",
            boxWidth: 8,
            boxHeight: 8,
            padding: 20,
            color: "#374151",
            font: { family: "Poppins", size: 13, weight: "500" },
          },
        },
        tooltip: {
          backgroundColor: "#111827",
          titleColor: "#fff",
          bodyColor: "#fff",
          padding: 12,
        },
      },

      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            color: "#6B7280",
            callback: function (value) {
              return value >= 1000 ? value / 1000 + "K" : value;
            },
            font: { family: "Poppins", size: 12 },
          },
          grid: { color: "#EEF2F7", drawBorder: false },
          border: { display: false },
        },
        x: {
          ticks: { color: "#6B7280", font: { family: "Poppins", size: 12 } },
          grid: { display: false },
          border: { display: false },
        },
      },

      animation: { duration: 900, easing: "easeOutQuart" },
    },
  });
}


// Forecast view controls: keep Monthly as the default and provide a useful Quarterly view.
(function () {
  const periodSelect = document.getElementById("forecastPeriodSelect");
  const viewSelect = document.getElementById("forecastViewSelect");
  const chartCanvas = document.getElementById("forecastMonthlyChart");
  if (!periodSelect || !viewSelect || !chartCanvas || typeof Chart === "undefined") return;

  const monthlyLabels = typeof forecastMonthLabels !== "undefined" && Array.isArray(forecastMonthLabels) ? forecastMonthLabels : [];
  const monthlyActual = typeof forecastActualData !== "undefined" && Array.isArray(forecastActualData) ? forecastActualData : [];
  const monthlyForecast = typeof forecastPredictedData !== "undefined" && Array.isArray(forecastPredictedData) ? forecastPredictedData : [];

  function renderQuarterly() {
    const labels = [];
    const actual = [];
    const forecast = [];
    for (let i = 0; i < monthlyLabels.length; i += 3) {
      const sliceLabels = monthlyLabels.slice(i, i + 3);
      if (!sliceLabels.length) continue;
      labels.push(sliceLabels[0].split(" ")[1] ? "Q" + (Math.floor((i % 12) / 3) + 1) + " " + sliceLabels[0].split(" ")[1] : sliceLabels[0]);
      actual.push(monthlyActual.slice(i, i + 3).reduce((sum, v) => sum + (Number(v) || 0), 0));
      forecast.push(monthlyForecast.slice(i, i + 3).reduce((sum, v) => sum + (Number(v) || 0), 0) || null);
    }
    return {labels, actual, forecast};
  }

  function setChartView(view) {
    // Chart.js stores the first chart instance on the canvas after construction in many builds,
    // but not all. Recreate cleanly by cloning the canvas to avoid stale datasets.
    const oldCanvas = document.getElementById("forecastMonthlyChart");
    const newCanvas = oldCanvas.cloneNode(false);
    oldCanvas.parentNode.replaceChild(newCanvas, oldCanvas);
    const source = view === "quarterly" ? renderQuarterly() : {
      labels: monthlyLabels,
      actual: monthlyActual,
      forecast: monthlyForecast
    };
    new Chart(newCanvas, {
      type: "bar",
      data: {
        labels: source.labels,
        datasets: [
          { label: "Actual Sales", data: source.actual, backgroundColor: "#4F46E5", borderRadius: 6, barThickness: 14 },
          { label: "Forecast Sales", data: source.forecast, backgroundColor: "#8B5CF6", borderRadius: 6, barThickness: 14 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: "top", align: "start" } },
        scales: {
          y: { beginAtZero: true, ticks: { callback: value => value >= 1000 ? value / 1000 + "K" : value } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  viewSelect.addEventListener("change", function () {
    setChartView(this.value);
  });

  // The period selector represents the upcoming forecast month; keep it functional without
  // changing the server-side model unexpectedly.
  periodSelect.addEventListener("change", function () {
    const value = this.value;
    if (!value) return;
    const label = this.options[this.selectedIndex].textContent.trim();
    const heading = document.querySelector(".sales-overview .section-header h4");
    if (heading) heading.textContent = "Sales Forecast (Monthly) — " + label.replace(/ forecast$/i, "");
  });
})();
