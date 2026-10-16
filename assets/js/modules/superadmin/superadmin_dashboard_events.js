(function () {
  let _chartRetries = 0;
  const initDashboardCharts = function () {
    if (!document.getElementById("kpiChart1")) return;
    if (typeof Chart === "undefined") {
      if (_chartRetries < 50) {
        _chartRetries++;
        setTimeout(initDashboardCharts, 100);
      }
      return;
    }
    _chartRetries = 0;
    // Shared options for sparklines
    const sparklineOptions = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false,
        },
        tooltip: {
          enabled: false,
        },
      },
      scales: {
        x: {
          display: false,
        },
        y: {
          display: false,
          min: 0,
        },
      },
      elements: {
        line: {
          tension: 0.4,
          borderWidth: 2,
        },
        point: {
          radius: 0,
        },
      },
    };

    const trends =
      window.LAVDIN && window.LAVDIN.SUPERADMIN_TRENDS
        ? window.LAVDIN.SUPERADMIN_TRENDS
        : {};

    // Real trends data from backend
    const labels = trends.labels || [];
    const data1 = trends.users || [];
    const data2 = trends.vendors || [];
    const data3 = trends.companies || [];
    const data4 = trends.bookings || [];
    const data5 = trends.active_subscriptions || [];
    const data6 = trends.unverified_users || [];

    const renderChart = (id, data, colorHex, r, g, b) => {
      const canvas = document.getElementById(id);
      if (!canvas) return;

      const existingChart = Chart.getChart(id);
      if (existingChart) {
        existingChart.destroy();
      }

      const ctx = canvas.getContext("2d");
      const gradient = ctx.createLinearGradient(0, 0, 0, 60);
      gradient.addColorStop(0, `rgba(${r}, ${g}, ${b}, 0.25)`);
      gradient.addColorStop(1, `rgba(${r}, ${g}, ${b}, 0.0)`);

      new Chart(canvas, {
        type: "line",
        data: {
          labels: labels,
          datasets: [
            {
              data: data,
              borderColor: colorHex,
              backgroundColor: gradient,
              fill: true,
              borderWidth: 2,
            },
          ],
        },
        options: Object.assign({}, sparklineOptions, {
          plugins: {
            filler: { propagate: true },
            legend: { display: false },
            tooltip: { enabled: false },
          },
        }),
      });
    };

    renderChart("kpiChart1", data1, "#0d6efd", 13, 110, 253); // Primary
    renderChart("kpiChart2", data2, "#198754", 25, 135, 84); // Success
    renderChart("kpiChart3", data3, "#0dcaf0", 13, 202, 240); // Info
    renderChart("kpiChart4", data4, "#ffc107", 255, 193, 7); // Warning
    renderChart("kpiChart5", data5, "#6f42c1", 111, 66, 193); // Purple
    renderChart("kpiChart6", data6, "#dc3545", 220, 53, 69); // Danger
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDashboardCharts);
  } else {
    initDashboardCharts();
  }
  window.addEventListener("lavdin:pageLoaded", initDashboardCharts);
})();
