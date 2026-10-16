(function () {
  "use strict";

  window.initLavdinAdminDashboard = function () {
    setTimeout(() => {
    if (!document.querySelector(".dashboard-page-container")) {
      return; // Not on the dashboard page
    }

    void "Lavdin Dashboard Logic Initializing...";

    window.LavdinDashboard = {
      showManual: () => {
        const modalEl = document.getElementById("manualHelpModal");
        if (modalEl) {
          try {
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
          } catch (e) {
            console.warn("LAVDIN: Failed to show modal via JS", e);
          }
        } else {
          console.warn("Manual modal not found.");
        }
      },
    };

    // Reset retry counters for third-party libraries so they don't permanently fail
    // if they take slightly longer to load during a previous PJAX navigation
    window._chartRetryCount = 0;
    window._doughnutRetryCount = 0;
    window._calRetryCount = 0;

    const initCharts = () => {
      if (typeof Chart === "undefined") {
        if (window._chartRetryCount++ < 30) {
          setTimeout(initCharts, 200);
        }
        return;
      }

      const lineCtx = document.getElementById("dashboardChart");
      if (lineCtx) {
        try {
          new Chart(lineCtx, {
            type: "line",
            data: {
              labels: window.LAVDIN_ADMIN_DATA ? window.LAVDIN_ADMIN_DATA.chartLabels : [],
              datasets: [
                {
                  label: "Tržby (€)",
                  data: window.LAVDIN_ADMIN_DATA ? window.LAVDIN_ADMIN_DATA.chartRevenue : [],
                  borderColor: "#10b981",
                  backgroundColor: "rgba(16, 185, 129, 0.1)",
                  borderWidth: 2,
                  yAxisID: "y",
                  tension: 0.3,
                  fill: true,
                },
                {
                  label: "Rezervácie",
                  data: window.LAVDIN_ADMIN_DATA ? window.LAVDIN_ADMIN_DATA.chartReservations : [],
                  borderColor: "#3b82f6",
                  backgroundColor: "rgba(59, 130, 246, 0.1)",
                  borderWidth: 2,
                  yAxisID: "y1",
                  tension: 0.3,
                  fill: true,
                }
              ]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              interaction: { mode: "index", intersect: false },
              plugins: {
                legend: { display: false },
                tooltip: {
                  backgroundColor: "rgba(15, 23, 42, 0.9)",
                  padding: 12,
                  bodySpacing: 8,
                  titleColor: "#94a3b8",
                  titleFont: { size: 11, weight: "600" }
                }
              },
              scales: {
                y: { type: "linear", display: true, position: "left", grid: { display: false } },
                y1: { type: "linear", display: true, position: "right", grid: { display: false } },
                x: { grid: { display: false } }
              }
            }
          });
        } catch(e) {}
      }

      const doughnutCtx = document.getElementById("servicesDoughnutChart");
      if (doughnutCtx) {
        const pieData = window.LAVDIN_ADMIN_DATA ? (window.LAVDIN_ADMIN_DATA.pieData || []) : [];
        const pieLabels = window.LAVDIN_ADMIN_DATA ? (window.LAVDIN_ADMIN_DATA.pieLabels || []) : [];
        
        if (pieData.length === 0) {
          doughnutCtx.parentNode.innerHTML = '<div class="text-center text-muted w-100 mt-5 pt-3"><i class="fas fa-chart-pie fa-2x mb-2" style="opacity:0.3"></i><br>Žiadne dáta</div>';
        } else {
          try {
            new Chart(doughnutCtx, {
              type: "doughnut",
              data: {
                labels: pieLabels,
                datasets: [{
                  data: pieData,
                  backgroundColor: ["#3b82f6", "#10b981", "#f59e0b", "#8b5cf6", "#ef4444"],
                  borderWidth: 0,
                  hoverOffset: 4
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "70%",
                plugins: {
                  legend: { position: "right", labels: { usePointStyle: true, padding: 15, font: { family: "Outfit, sans-serif", size: 11 } } },
                  tooltip: {
                    backgroundColor: "rgba(15, 23, 42, 0.9)",
                    padding: 10,
                    bodyFont: { size: 12 },
                    callbacks: {
                      label: function(context) {
                        let label = context.label || "";
                        if (label) label += ": ";
                        if (context.parsed !== null) label += context.parsed + " rez.";
                        return label;
                      }
                    }
                  }
                }
              }
            });
          } catch(e) {}
        }
      }
    };
    initCharts();

// 2. Reservations Logic
    const handleDateSelect = async (dateStr) => {
      try {
        const modalEl = document.getElementById("dayReservationsModal");
        if (!modalEl) return;
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        const listContainer = document.getElementById("reservationsList");
        const loadingIndicator = document.getElementById("reservationsLoading");
        const dateDisplay = document.getElementById("selectedDateDisplay");

        const dateObj = new Date(dateStr);
        if (dateDisplay)
          dateDisplay.textContent = dateObj.toLocaleDateString("sk-SK", {
            hour12: false,
          });

        modal.show();
        if (listContainer) listContainer.innerHTML = "";
        if (loadingIndicator) loadingIndicator.classList.remove("d-none");

        const response = await fetch(
          `/api/reservation/by-date?date=${dateStr}&company_id=${window.LAVDIN_ADMIN_DATA.companyId}`,
        );
        const result = await response.json();
        if (loadingIndicator) loadingIndicator.classList.add("d-none");

        if (result.success && listContainer) {
          const reservations = Array.isArray(result.data)
            ? result.data
            : result.data.data || [];
          if (reservations.length === 0) {
            listContainer.innerHTML =
              '<div class="text-center py-4 text-muted">Žiadne rezervácie na tento deň.</div>';
          } else {
            const frag = document.createDocumentFragment();
            reservations.forEach((res) => {
              let statusClass = "status-pending";
              let statusText = "Čaká";
              if (res.status === "confirmed") {
                statusClass = "status-confirmed";
                statusText = "Potvrdené";
              } else if (res.status === "cancelled") {
                statusClass = "status-cancelled";
                statusText = "Zrušené";
              } else if (res.status === "paid") {
                statusClass = "status-confirmed";
                statusText = "Zaplatené";
              }

              const resEl = document.createElement("div");
              resEl.className = "reservation-item d-flex align-items-center";

              let actionsHtml = "";
              if (res.status === "pending") {
                actionsHtml = `
                                    <div class="res-actions ms-2">
                                        <button type="button" class="res-action-btn btn-confirm" data-res-id="${res.id}" data-action="confirmed" title="Potvrdiť"><i class="fas fa-check"></i></button>
                                        <button type="button" class="res-action-btn" data-res-id="${res.id}" data-action="paid" title="Zaplatené" style="background:#dbeafe;color:#1e40af;"><i class="fas fa-credit-card"></i></button>
                                        <button type="button" class="res-action-btn btn-cancel" data-res-id="${res.id}" data-action="cancelled" title="Zrušiť"><i class="fas fa-times"></i></button>
                                    </div>
                                `;
              } else if (res.status === "confirmed") {
                actionsHtml = `
                                    <div class="res-actions ms-2">
                                        <button type="button" class="res-action-btn" data-res-id="${res.id}" data-action="paid" title="Zaplatené" style="background:#dbeafe;color:#1e40af;"><i class="fas fa-credit-card"></i></button>
                                        <button type="button" class="res-action-btn btn-cancel" data-res-id="${res.id}" data-action="cancelled" title="Zrušiť"><i class="fas fa-times"></i></button>
                                    </div>
                                `;
              }

              resEl.innerHTML = `
                                <div class="res-time me-3">${res.time}</div>
                                <div class="flex-grow-1">
                                    <div class="res-client">${res.client_name}</div>
                                    <div class="res-service">${res.service}</div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="status-badge ${statusClass}">${statusText}</span>
                                    ${actionsHtml}
                                </div>
                            `;
              frag.appendChild(resEl);
            });
            listContainer.appendChild(frag);
          }
        } else if (listContainer) {
          listContainer.innerHTML = `<div class="alert alert-danger">${result.error}</div>`;
        }
      } catch (error) {
        console.error("Day reservations error:", error);
      }
    };

    window.updateResStatus = async (orderId, status) => {
      const statusLabels = {
        confirmed: "potvrdené",
        cancelled: "zrušené",
        paid: "zaplatené",
      };
      if (
        !confirm(
          `Naozaj chcete zmeniť stav na ${statusLabels[status] || status}?`,
        )
      )
        return;
      try {
        const formData = new URLSearchParams();
        formData.append("order_id", orderId);
        formData.append("status", status);
        formData.append(
          "csrf_token",
          document.querySelector('meta[name="csrf-token"]')?.content ||
            "" ||
            document.querySelector('meta[name="csrf-token"]')?.content ||
            "" ||
            "",
        );
        const response = await fetch("/api/update_reservation_status", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: formData,
        });
        const result = await response.json();
        if (result.success) location.reload();
        else alert("Chyba: " + result.error);
      } catch (e) {
        alert("Chyba pri aktualizácii stavu.");
      }
    };

    const initAdminCalendar = () => {
      const calContainer = document.getElementById("adminSmartCalendar");
      if (calContainer && typeof SmartCalendar !== "undefined") {
        new SmartCalendar("adminSmartCalendar", {
          companyId: window.LAVDIN_ADMIN_DATA
            ? window.LAVDIN_ADMIN_DATA.companyId
            : null,
          allowAdminSelection: true,
          onDateSelect: handleDateSelect,
        });
      } else if (calContainer && typeof SmartCalendar === "undefined") {
        if (!window._calRetryCount) window._calRetryCount = 0;
        if (window._calRetryCount < 20) {
          window._calRetryCount++;
          setTimeout(initAdminCalendar, 200);
        }
      }
    };
    initAdminCalendar();

    const resList = document.getElementById("reservationsList");
    if (resList) {
      resList.addEventListener("click", function (e) {
        const btn = e.target.closest(".res-action-btn");
        if (btn) {
          const resId = btn.dataset.resId;
          const action = btn.dataset.action;
          if (resId && action) {
            updateResStatus(resId, action);
          }
        }
      });
    }

    const markShown = () => {
      const formData = new URLSearchParams();
      formData.append("action", "mark_read");
      formData.append(
        "csrf_token",
        document.querySelector('meta[name="csrf-token"]')?.content ||
          "" ||
          document.querySelector('meta[name="csrf-token"]')?.content ||
          "" ||
          "",
      );
      fetch("/api/app/update-popup", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: formData,
      }).catch((err) => console.error("Popup status update error:", err));

      try {
        const el = document.getElementById("tutorialPopup");
        if (el) {
          const inst = bootstrap.Modal.getInstance(el);
          if (inst) inst.hide();
        }
        setTimeout(() => {
          document
            .querySelectorAll(".modal-backdrop")
            .forEach((b) => b.remove());
          document.body.classList.remove("modal-open");
          document.body.style.overflow = "";
          document.documentElement.style.overflow = "";
          document.body.style.paddingRight = "";
        }, 300);
      } catch (e) {}
    };
    document
      .getElementById("closeTutorialBtn")
      ?.addEventListener("click", markShown);
    document
      .getElementById("startTutorialBtn")
      ?.addEventListener("click", function (e) {
        e.preventDefault();
        markShown();
        localStorage.removeItem("lavdin_tutorial_active");
        localStorage.removeItem("lavdin_tutorial_step");
        localStorage.removeItem("lavdin_tutorial_name");
        if (typeof startLavdinTutorial === "function") {
          setTimeout(startLavdinTutorial, 400);
        }
      });

    document
      .getElementById("btnStartTourManual")
      ?.addEventListener("click", function (e) {
        e.preventDefault();
        localStorage.removeItem("lavdin_tutorial_active");
        localStorage.removeItem("lavdin_tutorial_step");
        localStorage.removeItem("lavdin_tutorial_name");
        if (typeof startLavdinTutorial === "function") {
          startLavdinTutorial();
        }
      });

    const modalEl = document.getElementById("tutorialPopup");
    if (modalEl) {
      setTimeout(() => {
        try {
          if (modalEl.parentNode !== document.body) {
            document.body.appendChild(modalEl);
          }
          const m = new bootstrap.Modal(modalEl, {
            backdrop: "static",
            keyboard: false,
          });
          m.show();
        } catch (e) {}
      }, 800);
    }

    // 3. Notice Board logic
    try {
      document
        .getElementById("addNoticeForm")
        ?.addEventListener("submit", async function (e) {
          e.preventDefault();
          const btn = this.querySelector('button[type="submit"]');
          if (btn.disabled) return;

          btn.disabled = true;
          btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ukladám...';

          const fd = new FormData(this);
          fd.append("action", "create");
          fd.append(
            "csrf_token",
            document.querySelector('meta[name="csrf-token"]')?.content ||
              "" ||
              document.querySelector('meta[name="csrf-token"]')?.content ||
              "" ||
              "",
          );

          try {
            const r = await fetch("/api/app/manage-notices", {
              method: "POST",
              body: fd,
            });
            const data = await r.json();
            if (data.success) {
              location.reload();
            } else {
              alert(data.error || "Chyba pri ukladaní oznamu.");
              btn.disabled = false;
              btn.innerHTML = "Uložiť oznam";
            }
          } catch (err) {
            alert("Chyba spojenia.");
            btn.disabled = false;
            btn.innerHTML = "Uložiť oznam";
          }
        });
    } catch (e) {
      console.error("Notice board logic error:", e);
    }
    }, 100);
  };

  if (!window._adminIndexGlobalEventsBound) {
    window._adminIndexGlobalEventsBound = true;

    document.addEventListener("click", function (e) {
      const link = e.target.closest(".open-manual-link");
      if (link) {
        e.preventDefault();
        if (
          window.LavdinDashboard &&
          typeof window.LavdinDashboard.showManual === "function"
        ) {
          window.LavdinDashboard.showManual();
        }
      }
    });

    // CSP-Compliant delegation for notice board removal
    document.addEventListener("click", async function (e) {
      const btn = e.target.closest(".delete-notice-btn");
      if (!btn) return;

      e.preventDefault();
      const id = btn.dataset.id;
      if (!id) return;

      if (!confirm("Naozaj chcete vymazať tento oznam?")) return;

      try {
        const fd = new FormData();
        fd.append("action", "delete");
        fd.append("id", id);
        fd.append(
          "csrf_token",
          document.querySelector('meta[name="csrf-token"]')?.content ||
            "" ||
            document.querySelector('meta[name="csrf-token"]')?.content ||
            "" ||
            "",
        );

        const r = await fetch("/api/app/manage-notices", {
          method: "POST",
          body: fd,
        });
        const data = await r.json();

        if (data.success) {
          location.reload();
        } else {
          alert(data.error || "Chyba pri mazaní oznamu.");
        }
      } catch (err) {
        console.error("Delete notice error:", err);
        alert("Chyba spojenia pri mazaní.");
      }
    });

    // Global modal cleanup
    document.addEventListener("hidden.bs.modal", function () {
      if (document.querySelectorAll(".modal.show").length === 0) {
        document.querySelectorAll(".modal-backdrop").forEach((b) => b.remove());
        document.body.classList.remove("modal-open");
        document.body.style.overflow = "";
        document.documentElement.style.overflow = "";
        document.body.style.paddingRight = "";
      }
    });
    if (document.readyState === "loading") {
      document.addEventListener(
        "DOMContentLoaded",
        window.initLavdinAdminDashboard,
      );
    } else {
      window.initLavdinAdminDashboard();
    }
    window.addEventListener(
      "lavdin:pageLoaded",
      window.initLavdinAdminDashboard,
    );
  }
})();
