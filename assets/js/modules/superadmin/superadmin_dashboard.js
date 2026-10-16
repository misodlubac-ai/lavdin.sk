(function () {
  let _chartRetries = 0;
  let _actionRetries = 0;

  const initDashboardCharts = function () {
    if (!document.getElementById("kpiChart1")) {
      if (_chartRetries < 20) {
        _chartRetries++;
        setTimeout(initDashboardCharts, 100);
      }
      return;
    }
    if (typeof Chart === "undefined") {
      if (_chartRetries < 50) {
        _chartRetries++;
        setTimeout(initDashboardCharts, 100);
      }
      return;
    }

    const sparklineOptions = {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { enabled: false },
      },
      scales: {
        x: { display: false },
        y: { display: false, min: 0 },
      },
      elements: {
        line: { tension: 0.4, borderWidth: 2 },
        point: { radius: 0, hitRadius: 10, hoverRadius: 4 },
      },
    };

    const trends = window.SUPERADMIN_TRENDS || {};
    const labels = trends.labels || [];

    const renderChart = (id, data, colorHex, r, g, b) => {
      const canvas = document.getElementById(id);
      if (!canvas) return;

      const existingChart = Chart.getChart(id);
      if (existingChart) {
        existingChart.destroy();
      }

      const ctx = canvas.getContext("2d");
      const gradient = ctx.createLinearGradient(0, 0, 0, 70);
      gradient.addColorStop(0, `rgba(${r}, ${g}, ${b}, 0.3)`);
      gradient.addColorStop(1, `rgba(${r}, ${g}, ${b}, 0.0)`);

      new Chart(canvas, {
        type: "line",
        data: {
          labels: labels,
          datasets: [
            {
              data: data || [],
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

    // Render each sparkline
    renderChart("kpiChart1", trends.users, "#0d6efd", 13, 110, 253);
    renderChart("kpiChart2", trends.free_companies, "#198754", 25, 135, 84);
    renderChart("kpiChart3", trends.companies, "#0dcaf0", 13, 202, 240);
    renderChart("kpiChart4", trends.bookings, "#ffc107", 255, 193, 7);
    renderChart(
      "kpiChart5",
      trends.active_subscriptions,
      "#6f42c1",
      111,
      66,
      193,
    );
    renderChart("kpiChart6", trends.unverified_users, "#dc3545", 220, 53, 69);
  };

  const bindQuickActions = function () {
    const btnClear = document.getElementById("btn-clear-cache");
    if (btnClear) {
      // Remove previous listeners just in case
      const newBtn = btnClear.cloneNode(true);
      btnClear.parentNode.replaceChild(newBtn, btnClear);

      newBtn.addEventListener("click", function () {
        const btn = this;
        const originalContent = btn.innerHTML;
        btn.innerHTML =
          '<div class="sa-qa-icon bg-warning bg-opacity-10 text-warning me-3 shadow-sm"><span class="spinner-border spinner-border-sm text-warning" role="status" aria-hidden="true"></span></div><div class="fw-bold">Vymazávam...</div>';
        btn.disabled = true;

        const tokenInput = document.getElementById("sa-csrf-token");
        const csrfToken = tokenInput ? tokenInput.value : "";

        const formData = new FormData();
        formData.append("action", "clear_assets_cache");
        formData.append("csrf_token", csrfToken);

        fetch("/superadmin/debug", {
          method: "POST",
          body: formData,
        })
          .then((response) => {
            if (response.ok) {
              btn.innerHTML =
                '<div class="sa-qa-icon bg-success bg-opacity-10 text-success me-3 shadow-sm"><i class="fas fa-check fs-5"></i></div><div class="fw-bold text-success">Vymazané!</div>';
            } else {
              btn.innerHTML =
                '<div class="sa-qa-icon bg-danger bg-opacity-10 text-danger me-3 shadow-sm"><i class="fas fa-times fs-5"></i></div><div class="fw-bold text-danger">Chyba</div>';
            }
            setTimeout(() => {
              btn.innerHTML = originalContent;
              btn.disabled = false;
            }, 3000);
          })
          .catch(() => {
            btn.innerHTML =
              '<div class="sa-qa-icon bg-danger bg-opacity-10 text-danger me-3 shadow-sm"><i class="fas fa-times fs-5"></i></div><div class="fw-bold text-danger">Chyba</div>';
            setTimeout(() => {
              btn.innerHTML = originalContent;
              btn.disabled = false;
            }, 3000);
          });
      });
    } else {
      if (_actionRetries < 20) {
        _actionRetries++;
        setTimeout(bindQuickActions, 100);
      }
    }
  };

  const initAll = function () {
    _chartRetries = 0; // reset retries
    _actionRetries = 0;
    initDashboardCharts();
    bindQuickActions();
  };

  // Support both direct load and Lavdin SPA navigation
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAll);
  } else {
    initAll();
  }

  // Explicitly listen for Lavdin's SPA page load event
  window.addEventListener("lavdin:pageLoaded", function () {
    initAll();
  });
})();
