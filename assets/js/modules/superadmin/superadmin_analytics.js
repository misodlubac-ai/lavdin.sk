(function () {
  const initAnalytics = function () {
    // Render Chart.js with correct styling based on platform active theme
    let retries = 0;
    const initChart = () => {
      const ctx = document.getElementById("analyticsChart");
      if (!ctx) {
        if (retries < 20) {
          retries++;
          setTimeout(initChart, 100);
        }
        return;
      }

      if (typeof Chart !== "undefined") {
        const isDarkTheme =
          document.documentElement.getAttribute("data-bs-theme") === "dark";
        const gridColor = isDarkTheme
          ? "rgba(255, 255, 255, 0.08)"
          : "rgba(0, 0, 0, 0.04)";
        const textColor = isDarkTheme ? "#94a3b8" : "#64748b";

        let existingChart = Chart.getChart("analyticsChart");
        if (existingChart) {
          existingChart.destroy();
        }

        if (!window.CHART_DATA) {
          console.warn(
            "CHART_DATA is undefined, skipping chart initialization",
          );
          return;
        }

        new Chart(ctx, {
          type: "line",
          data: {
            labels: window.CHART_DATA.labels,
            datasets: [
              {
                label: "Zobrazenia stránky",
                data: window.CHART_DATA.pvs,
                borderColor: "#3b82f6",
                backgroundColor: "rgba(59, 130, 246, 0.05)",
                borderWidth: 3,
                fill: true,
                tension: 0.3,
              },
              {
                label: "Unikátni návštevníci",
                data: window.CHART_DATA.uniques,
                borderColor: "#10b981",
                backgroundColor: "transparent",
                borderWidth: 2.5,
                borderDash: [5, 5],
                fill: false,
                tension: 0.3,
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: "top",
                labels: {
                  color: textColor,
                  font: {
                    family: "Inter, system-ui",
                    size: 12,
                    weight: "600",
                  },
                },
              },
            },
            scales: {
              x: {
                grid: {
                  color: gridColor,
                },
                ticks: {
                  color: textColor,
                },
              },
              y: {
                beginAtZero: true,
                grid: {
                  color: gridColor,
                },
                ticks: {
                  color: textColor,
                  precision: 0,
                },
              },
            },
          },
        });
      } else {
        if (retries < 20) {
          retries++;
          setTimeout(initChart, 200);
        } else {
          console.warn("Chart.js failed to load after multiple attempts.");
        }
      }
    };
    initChart();

    const initModal = () => {
      if (typeof bootstrap === "undefined") {
        setTimeout(initModal, 100);
        return;
      }

      // Clean up any stale modal backdrops/locks in the body from previous AJAX swaps
      document.querySelectorAll(".modal-backdrop").forEach((el) => el.remove());
      document.body.classList.remove("modal-open");
      document.body.style.overflow = "";
      document.body.style.paddingRight = "";

      // Handle duplicate journeyModal elements in the body from previous AJAX swaps
      const modals = document.querySelectorAll("#journeyModal");
      if (modals.length > 1) {
        for (let i = 0; i < modals.length - 1; i++) {
          const inst = bootstrap.Modal.getInstance(modals[i]);
          if (inst) inst.dispose();
          modals[i].remove();
        }
      }

      const container = document.getElementById("analyticsPageContainer");
      const modalEl = document.getElementById("journeyModal");

      if (container && modalEl) {
        let journeyModal = bootstrap.Modal.getInstance(modalEl);
        if (!journeyModal) {
          journeyModal = new bootstrap.Modal(modalEl);
        }

        // Dynamic click listener scoped cleanly to this container to prevent duplicates and memory leaks!
        container.addEventListener("click", function (e) {
          const btn = e.target.closest(".view-journey-btn");
          if (!btn) return;

          try {
            const data = JSON.parse(btn.dataset.sessionInfo);

            // Populate elements scoped strictly to the modalEl
            modalEl.querySelector("#modalEntryTime").innerText =
              data.entry_time;
            modalEl.querySelector("#modalDwellTime").innerText =
              data.duration + " s";
            modalEl.querySelector("#modalIp").innerText = data.ip || "—";
            modalEl.querySelector("#modalPageUrl").innerText = data.page_url;
            modalEl.querySelector("#modalReferrer").innerText = data.referrer;

            const exitBlock = modalEl.querySelector("#modalExitDestBlock");
            if (data.exit_dest) {
              exitBlock.style.display = "block";
              modalEl.querySelector("#modalExitDest").innerText =
                data.exit_dest;
            } else {
              exitBlock.style.display = "none";
            }

            const clicks = data.clicks || [];
            modalEl.querySelector("#modalClicksCount").innerText =
              clicks.length;

            const timeline = modalEl.querySelector("#modalTimeline");
            timeline.innerHTML = "";

            if (clicks.length === 0) {
              timeline.innerHTML =
                '<div class="text-muted small py-2">Používateľ na stránke neklikol na žiadne prvky pred odchodom.</div>';
            } else {
              clicks.forEach((click) => {
                const tag = (click.tag || "unknown").toLowerCase();
                const badgeClass = ["a", "button", "input", "select"].includes(
                  tag,
                )
                  ? tag
                  : "generic";

                const item = document.createElement("div");
                item.className = "click-timeline-item " + badgeClass;

                let elDesc = click.selector || tag;
                if (click.text) {
                  elDesc += ' ("' + click.text + '")';
                }

                let actionText = "Klikol na element: ";
                if (tag === "a") {
                  actionText = "Preklikol odkaz: ";
                } else if (tag === "button") {
                  actionText = "Stlačil tlačidlo: ";
                } else if (tag === "input") {
                  actionText = "Vyplnil vstup: ";
                }

                let detailHtml = "";
                if (click.href) {
                  detailHtml =
                    '<div class="font-monospace text-muted mt-1" style="font-size:0.68rem; word-break:break-all;">Href: ' +
                    click.href +
                    "</div>";
                }

                item.innerHTML = `
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="tag-badge ${badgeClass}">${tag}</span>
                                        <strong class="small ms-2 text-dark">${actionText}</strong>
                                        <span class="text-muted font-monospace small">${elDesc}</span>
                                    </div>
                                    <span>+${click.time}s</span>
                                </div>
                                ${detailHtml}
                            `;
                timeline.appendChild(item);
              });
            }

            journeyModal.show();
          } catch (err) {
            console.error("Journey load error:", err);
          }
        });
      }
    };
    initModal();
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAnalytics);
  } else {
    // Run immediately if already loaded (AJAX navigation)
    initAnalytics();
  }
  window.addEventListener("lavdin:pageLoaded", initAnalytics);
})();
