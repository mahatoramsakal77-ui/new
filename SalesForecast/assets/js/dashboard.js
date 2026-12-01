// =====================================================
// Sales Overview Chart (real data from PHP)
// =====================================================

const salesChart = document.getElementById("salesChart");

if (salesChart) {
  new Chart(salesChart, {
    type: "line",

    data: {
      labels: typeof dashboardMonthLabels !== "undefined" ? dashboardMonthLabels : [],

      datasets: [
        {
          label: "Actual Sales",

          data: typeof dashboardActualData !== "undefined" ? dashboardActualData : [],

          borderColor: "#4F46E5",
          backgroundColor: "#4F46E5",

          borderWidth: 3,

          fill: false,

          tension: 0.45,

          pointRadius: 3,

          pointHoverRadius: 6,

          pointBackgroundColor: "#4F46E5",

          pointBorderColor: "#ffffff",

          pointBorderWidth: 2,
        },

        {
          label: "3-Day Trend",

          data: typeof dashboardTrendData !== "undefined" ? dashboardTrendData : [],

          borderColor: "#8B5CF6",

          backgroundColor: "#8B5CF6",

          borderWidth: 3,

          borderDash: [7, 7],

          fill: false,

          tension: 0.45,

          pointRadius: 3,

          pointHoverRadius: 6,

          pointBackgroundColor: "#8B5CF6",

          pointBorderColor: "#ffffff",

          pointBorderWidth: 2,
        },
      ],
    },

    options: {
      responsive: true,

      maintainAspectRatio: false,

      interaction: {
        mode: "index",

        intersect: false,
      },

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
          callbacks: {
            label: function (context) {
              return context.dataset.label + ": Rs. " + Number(context.parsed.y).toLocaleString();
            },
          },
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
          ticks: {
            color: "#6B7280",
            autoSkip: true,
            maxTicksLimit: 10,
            maxRotation: 0,
            font: { family: "Poppins", size: 12 }
          },
          grid: { display: false },
          border: { display: false },
        },
      },

      animation: { duration: 900, easing: "easeOutQuart" },
    },
  });
}

// =====================================================
// Sales by Category Chart (real data from PHP)
// =====================================================

const centerText = {
  id: "centerText",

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
    ctx.fillText(typeof dashboardCategoryTotal !== "undefined" ? dashboardCategoryTotal : "Rs. 0", x, y + 18);

    ctx.restore();
  },
};

const categoryChart = document.getElementById("categoryChart");

if (categoryChart) {
  new Chart(categoryChart, {
    type: "doughnut",

    data: {
      labels: typeof dashboardCategoryLabels !== "undefined" ? dashboardCategoryLabels : [],

      datasets: [
        {
          data: typeof dashboardCategoryData !== "undefined" ? dashboardCategoryData : [],

          backgroundColor: [
            "#4F46E5",
            "#3B82F6",
            "#8B5CF6",
            "#F59E0B",
            "#14B8A6",
            "#EC4899",
          ],

          borderWidth: 0,

          hoverOffset: 8,
        },
      ],
    },

    options: {
      responsive: true,

      maintainAspectRatio: false,

      radius: "90%",

      cutout: "75%",

      plugins: {
        legend: {
          display: false,
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              return context.label + ": " + context.parsed + "%";
            },
          },
        },
      },
    },
    plugins: [centerText],
  });
}


// =====================================================
// Manual Dashboard Date Range Validation
// =====================================================

document.addEventListener("DOMContentLoaded", function () {
  const form = document.querySelector(".date-filter");
  const start = document.getElementById("dashboardStartDate");
  const end = document.getElementById("dashboardEndDate");

  if (!form || !start || !end) return;

  form.addEventListener("submit", function (event) {
    if (!start.value || !end.value) {
      event.preventDefault();
      if (typeof Swal !== "undefined") {
        Swal.fire({
          icon: "warning",
          title: "Date Range Required",
          text: "Please select both a start date and an end date."
        });
      }
      return;
    }

    if (start.value > end.value) {
      event.preventDefault();
      if (typeof Swal !== "undefined") {
        Swal.fire({
          icon: "warning",
          title: "Invalid Date Range",
          text: "Please choose an end date that is on or after the start date."
        });
      }
    }
  });
});


// =====================================================
// Dashboard chart resize after sidebar/layout changes
// =====================================================

window.addEventListener("resize", function () {
  if (typeof Chart === "undefined") return;

  Chart.instances && Object.values(Chart.instances).forEach(function (chart) {
    if (chart && typeof chart.resize === "function") {
      chart.resize();
    }
  });
});

$(document).on("click", ".menu-btn", function () {
  setTimeout(function () {
    window.dispatchEvent(new Event("resize"));
  }, 350);
});
