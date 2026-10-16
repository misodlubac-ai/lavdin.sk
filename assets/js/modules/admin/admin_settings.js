(function () {
  "use strict";

  function initLavdinAdminSettings() {
    if (!document.querySelector(".settings-main-container")) return;

    /**
     * Settings Global Navigation & Utils
     */
    if (!window._settingsNavInited) {
      window._settingsNavInited = true;

      window.activateSettingsTab = (targetSelector) => {
        if (!targetSelector) return;

        // 1. Panes
        document
          .querySelectorAll(".tab-pane")
          .forEach((p) => p.classList.remove("show", "active"));
        const target = document.querySelector(targetSelector);
        if (target) target.classList.add("show", "active");

        // 2. Navigation items
        document
          .querySelectorAll(".nav-link, .strip-btn")
          .forEach((el) => el.classList.remove("active"));
        document
          .querySelectorAll(
            `[data-bs-target="${targetSelector}"], [data-target-pill="${targetSelector}"]`,
          )
          .forEach((el) => el.classList.add("active"));

        const viewName = targetSelector.replace("#v-pills-", "");

        // 2.5 Synchronize Second Sidebar Groups
        const activeSidebarLink = document.querySelector(
          `.settings-nav [data-bs-target="${targetSelector}"]`,
        );
        if (activeSidebarLink) {
          const activeGroup = activeSidebarLink.closest(
            ".settings-group-container",
          );
          if (activeGroup) {
            document
              .querySelectorAll(".settings-nav .settings-group-container")
              .forEach((g) => (g.style.display = "none"));
            activeGroup.style.display = "block";
          }
        }
        const activeMobileLink = document.querySelector(
          `.settings-mobile-nav [data-target-pill="${targetSelector}"]`,
        );
        if (activeMobileLink) {
          const activeMobileGroup = activeMobileLink.closest(
            ".settings-mobile-group-container",
          );
          if (activeMobileGroup) {
            document
              .querySelectorAll(
                ".settings-mobile-nav .settings-mobile-group-container",
              )
              .forEach((g) => (g.style.display = "none"));
            activeMobileGroup.style.display = "block";
          }
        }

        // Synchronize the first (primary) sidebar settings links
        document
          .querySelectorAll(
            "#sidebar.dashboard-sidebar .nav-link, .dashboard-sidebar .nav-link",
          )
          .forEach((link) => {
            const href = link.getAttribute("href");
            if (
              href &&
              (href.includes("view=" + viewName) ||
                href.endsWith("view=" + viewName))
            ) {
              link.classList.add("active");

              // Expand the parent accordion if collapsed
              const acc = link.closest(".sidebar-accordion");
              if (acc && !acc.classList.contains("active")) {
                acc.classList.add("active");
              }
            }
          });

        // 3. Close offcanvas
        const ocEl = document.getElementById("mobileSettingsNav");
        if (ocEl && typeof bootstrap !== "undefined" && bootstrap.Offcanvas) {
          const oc = bootstrap.Offcanvas.getInstance(ocEl);
          if (oc) oc.hide();
        }

        // 4. URL & Form Persistence
        const url = new URL(window.location.href);
        url.searchParams.set("view", viewName);

        const newFullUrl = url.pathname + url.search + targetSelector;
        if (
          history.pushState &&
          window.location.pathname +
            window.location.search +
            window.location.hash !==
            newFullUrl
        ) {
          history.pushState(
            {
              view: viewName,
              tab: targetSelector,
            },
            "",
            newFullUrl,
          );
        }

        const form = document.getElementById("mainSettingsForm");
        if (form) {
          const currentAction =
            form.getAttribute("action") || window.location.href;
          const formUrl = new URL(currentAction, window.location.href);
          formUrl.searchParams.set("view", viewName);
          form.setAttribute("action", formUrl.pathname + formUrl.search);
        }

        // 5. Scroll strip
        const stripBtn = document.querySelector(
          `.settings-tab-strip [data-target-pill="${targetSelector}"]`,
        );
        if (stripBtn)
          stripBtn.scrollIntoView({
            behavior: "smooth",
            block: "nearest",
            inline: "center",
          });
      };

      document.body.addEventListener("click", (e) => {
        if (!document.querySelector(".settings-main-container")) return;

        const el = e.target.closest("[data-bs-target], [data-target-pill]");
        if (el) {
          const target =
            el.getAttribute("data-bs-target") ||
            el.getAttribute("data-target-pill");
          if (target && target.startsWith("#v-pills-")) {
            e.preventDefault();
            e.stopPropagation();
            window.activateSettingsTab(target);
          }
        }

        const menuBtn = e.target.closest("#mobileSettingsMenuBtn");
        if (menuBtn) {
          e.preventDefault();
          e.stopPropagation();
          const ocEl = document.getElementById("mobileSettingsNav");
          if (ocEl && typeof bootstrap !== "undefined" && bootstrap.Offcanvas) {
            try {
              bootstrap.Offcanvas.getOrCreateInstance(ocEl).show();
            } catch (e) {
              console.warn("LAVDIN: Offcanvas error", e);
            }
          }
        }
      });

      window.addEventListener("popstate", () => {
        if (document.querySelector(".settings-main-container"))
          window.checkSettingsState();
      });
      window.addEventListener("hashchange", () => {
        if (document.querySelector(".settings-main-container"))
          window.checkSettingsState();
      });
    }

    // Move strip to header target (Fixes fixed positioning inside transformed containers)
    const target = document.getElementById("settings-strip-target");
    const allStrips = document.querySelectorAll("#settingsTabStrip");
    let newStrip = null;

    allStrips.forEach((s) => {
      if (!target || !target.contains(s)) {
        newStrip = s;
      }
    });

    if (newStrip && target) {
      target.innerHTML = "";
      target.appendChild(newStrip);

      newStrip.style.display = "flex";
      const activeBtn = newStrip.querySelector(".strip-btn.active");
      if (activeBtn) {
        setTimeout(() => {
          activeBtn.scrollIntoView({
            behavior: "smooth",
            block: "nearest",
            inline: "center",
          });
        }, 100);
      }
    }

    if (!window.checkSettingsState) {
      window.checkSettingsState = () => {
        const urlParams = new URLSearchParams(window.location.search);
        const currentView = urlParams.get("view");
        const currentHash = window.location.hash;

        if (currentHash && currentHash.startsWith("#v-pills-")) {
          window.activateSettingsTab(currentHash);
        } else if (currentView) {
          window.activateSettingsTab("#v-pills-" + currentView);
        }
      };
    }
    setTimeout(() => window.checkSettingsState(), 50);

    /**
     * PERSONAL PROFILE STATS
     */
    const statsWrapper = document.getElementById("personalStatsWrapper");
    if (statsWrapper && statsWrapper.dataset.userId) {
      const userId = statsWrapper.dataset.userId;
      if (userId && userId != 0) {
        fetch(`/api/user/profile?id=${userId}`)
          .then((res) => res.json())
          .then((data) => {
            if (data.success && data.data.stats) {
              document.getElementById("stat_topics").textContent =
                data.data.stats.topics || 0;
              document.getElementById("stat_posts").textContent =
                data.data.stats.posts || 0;
              document.getElementById("stat_reviews").textContent =
                data.data.stats.reviews || 0;
              document.getElementById("stat_reservations").textContent =
                data.data.stats.reservations || 0;
              statsWrapper.style.display = "block";
            }
          })
          .catch((err) => console.error(err));
      }
    }

    /**
     * HOURS MODULE COPY LOGIC
     */
    document.querySelectorAll(".copy-hours-btn").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.preventDefault();
        const rows = document.querySelectorAll("#v-pills-hours .hour-row");
        if (rows.length === 0) return;
        
        const mondayRow = rows[0];
        const toggle = mondayRow.querySelector(".form-check-input");
        const isOpen = toggle ? toggle.checked : false;
        
        const inputs = mondayRow.querySelectorAll('input[type="time"]');
        const start = inputs[0] ? inputs[0].value : "";
        const end = inputs[1] ? inputs[1].value : "";
        const breakStart = inputs[2] ? inputs[2].value : "";
        const breakEnd = inputs[3] ? inputs[3].value : "";
        
        rows.forEach((row, i) => {
          if (i > 0 && i < 5) { // Tue(1) to Fri(4)
            const rowToggle = row.querySelector(".form-check-input");
            const rowInputs = row.querySelectorAll('input[type="time"]');
            
            if (rowToggle) rowToggle.checked = isOpen;
            if (rowInputs[0]) rowInputs[0].value = start;
            if (rowInputs[1]) rowInputs[1].value = end;
            if (rowInputs[2]) rowInputs[2].value = breakStart;
            if (rowInputs[3]) rowInputs[3].value = breakEnd;
          }
        });
        
        // Show feedback
        document.querySelectorAll(".dash-alert").forEach((el) => el.remove());
        const alertDiv = document.createElement("div");
        alertDiv.className = "dash-alert success animate-fade-in";
        alertDiv.innerHTML = `
            <div class="dash-alert-icon"><i class="fas fa-check-circle"></i></div>
            <div class="dash-alert-text">Hodiny z pondelka boli skopírované na utorok - piatok.</div>
            <div class="dash-alert-close"><i class="fas fa-times"></i></div>
        `;
        alertDiv.querySelector(".dash-alert-close").addEventListener("click", () => alertDiv.remove());
        const container = document.querySelector(".settings-content-area") || document.body;
        if (container) {
          container.prepend(alertDiv);
          alertDiv.scrollIntoView({ behavior: "smooth", block: "center" });
        }
        setTimeout(() => {
          alertDiv.style.opacity = "0";
          alertDiv.style.transition = "opacity 0.4s ease";
          setTimeout(() => alertDiv.remove(), 400);
        }, 5000);
      });
    });

    /**
     * SHOWCASE MODULE LOGIC
     */
    const addSCBtn = document.getElementById("btnAddShowcaseToggle");
    const addSCCollapse = document.getElementById("collapseAddSC");
    if (
      addSCBtn &&
      addSCCollapse &&
      typeof bootstrap !== "undefined" &&
      bootstrap.Collapse
    ) {
      addSCCollapse.addEventListener("show.bs.collapse", () => {
        addSCBtn.classList.replace("btn-primary", "btn-danger");
        const span = addSCBtn.querySelector("span");
        if (span) span.textContent = "Zavrieť";
        const icon = addSCBtn.querySelector("i");
        if (icon) icon.classList.replace("fa-plus", "fa-times");
      });
      addSCCollapse.addEventListener("hide.bs.collapse", () => {
        addSCBtn.classList.replace("btn-danger", "btn-primary");
        const span = addSCBtn.querySelector("span");
        if (span) span.textContent = "Pridať ukážku";
        const icon = addSCBtn.querySelector("i");
        if (icon) icon.classList.replace("fa-times", "fa-plus");
      });
    }

    const scServiceSelect = document.getElementById("sc_service_id");
    if (scServiceSelect) {
      scServiceSelect.addEventListener("change", function () {
        const selectedOpt = this.options[this.selectedIndex];
        if (selectedOpt && selectedOpt.value !== "") {
          const name = selectedOpt.getAttribute("data-name");
          const desc = selectedOpt.getAttribute("data-desc");

          const titleInput = document.querySelector('input[name="sc_title"]');
          const descTextarea = document.querySelector(
            'textarea[name="sc_description"]',
          );

          if (titleInput && titleInput.value === "") {
            titleInput.value = name;
          }
          if (descTextarea && descTextarea.value === "") {
            descTextarea.value = desc;
          }
        }
      });
    }

    /**
     * EVENTS MODULE LOGIC
     */
    const resSwitch = document.getElementById("eventResSwitch");
    const capWrap = document.getElementById("eventCapacityWrap");
    if (resSwitch && capWrap) {
      resSwitch.addEventListener("change", function () {
        capWrap.style.display = this.checked ? "block" : "none";
      });
    }

    const addEventBtn = document.getElementById("btnAddEventToggle");
    const addEventCollapse = document.getElementById("collapseAddEvent");
    if (
      addEventBtn &&
      addEventCollapse &&
      typeof bootstrap !== "undefined" &&
      bootstrap.Collapse
    ) {
      addEventCollapse.addEventListener("show.bs.collapse", () => {
        addEventBtn.classList.replace("btn-primary", "btn-danger");
        const span = addEventBtn.querySelector("span");
        if (span) span.textContent = "Zavrieť";
        const icon = addEventBtn.querySelector("i");
        if (icon) icon.classList.replace("fa-plus", "fa-times");
      });
      addEventCollapse.addEventListener("hide.bs.collapse", () => {
        addEventBtn.classList.replace("btn-danger", "btn-primary");
        const span = addEventBtn.querySelector("span");
        if (span) span.textContent = "Pridať udalosť";
        const icon = addEventBtn.querySelector("i");
        if (icon) icon.classList.replace("fa-times", "fa-plus");
      });
    }

    /**
     * EMBED CODE LOGIC
     */
    const copyEmbedBtn = document.getElementById("copyEmbedBtn");
    if (copyEmbedBtn) {
      copyEmbedBtn.addEventListener("click", function () {
        const input = document.getElementById("embedCodeInput");
        input.select();
        input.setSelectionRange(0, 99999); // For mobile devices

        navigator.clipboard
          .writeText(input.value)
          .then(() => {
            const span = this.querySelector(".btn-text");
            const icon = this.querySelector("i") || this.querySelector("svg");

            if (span) span.innerText = "Skopírované!";
            if (icon) {
              if (icon.tagName.toLowerCase() === "svg") {
                icon.classList.remove("fa-copy", "text-primary");
                icon.classList.add("fa-check", "text-success");
                icon.setAttribute("data-icon", "check");
              } else {
                icon.className = "fas fa-check text-success";
              }
            }

            setTimeout(() => {
              if (span) span.innerText = "Kopírovať kód";
              if (icon) {
                if (icon.tagName.toLowerCase() === "svg") {
                  icon.classList.remove("fa-check", "text-success");
                  icon.classList.add("fa-copy", "text-primary");
                  icon.setAttribute("data-icon", "copy");
                } else {
                  icon.className = "fas fa-copy text-primary";
                }
              }
            }, 2000);
          })
          .catch((err) => {
            console.error("Failed to copy: ", err);
          });
      });
    }

    /**
     * AJAX FORM SUBMISSION & FEEDBACK (Modern AJAX Foundation)
     */
    const form = document.getElementById("mainSettingsForm");
    if (form) {
      const showFeedback = (type, message) => {
        // Remove existing alerts
        document.querySelectorAll(".dash-alert").forEach((el) => el.remove());

        const alertDiv = document.createElement("div");
        alertDiv.className = `dash-alert ${type} animate-fade-in`;
        const icon =
          type === "success" ? "fa-check-circle" : "fa-exclamation-triangle";
        alertDiv.innerHTML = `
                        <div class="dash-alert-icon"><i class="fas ${icon}"></i></div>
                        <div class="dash-alert-text">${message}</div>
                        <div class="dash-alert-close"><i class="fas fa-times"></i></div>
                    `;

        alertDiv
          .querySelector(".dash-alert-close")
          .addEventListener("click", () => alertDiv.remove());

        const container = document.querySelector(".settings-content-area");
        if (container) {
          container.prepend(alertDiv);
          alertDiv.scrollIntoView({
            behavior: "smooth",
            block: "center",
          });
        }

        // Auto-hide if success
        if (type === "success") {
          setTimeout(() => {
            alertDiv.style.opacity = "0";
            alertDiv.style.transition = "opacity 0.4s ease";
            setTimeout(() => alertDiv.remove(), 400);
          }, 5000);
        }
      };

      const setLoading = (isLoading) => {
        const btns = form.querySelectorAll('button[type="submit"]');
        btns.forEach((btn) => {
          if (isLoading) {
            btn.dataset.originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML =
              '<i class="fas fa-spinner fa-spin me-2"></i> Ukladám...';
          } else {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.originalHtml || btn.innerHTML;
          }
        });
      };

      form.addEventListener("submit", function (e) {
        if (e.submitter && e.submitter.hasAttribute("data-confirm")) {
          const msg = e.submitter.getAttribute("data-confirm");
          if (!confirm(msg)) {
            e.preventDefault();
            return;
          }
        }

        e.preventDefault();

        const formData = new FormData(this);
        if (e.submitter && e.submitter.name) {
          formData.append(e.submitter.name, e.submitter.value);
        }

        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
        const currentCsrf = metaCsrf ? metaCsrf.content : '';
        if (currentCsrf) {
            formData.set('csrf_token', currentCsrf);
        }

        setLoading(true);

        const currentAction =
          this.getAttribute("action") || window.location.href;
        const url = new URL(currentAction, window.location.href);
        url.searchParams.set("ajax", "1");
        url.hash = "";
        const ajaxUrl = url.pathname + url.search;

        fetch(ajaxUrl, {
          method: "POST",
          body: formData,
          headers: {
            "X-Requested-With": "XMLHttpRequest",
            "X-CSRF-Token": currentCsrf
          },
        })
          .then(async (response) => {
            const text = await response.text();
            try {
              return JSON.parse(text);
            } catch (err) {
              console.error("JSON Parse Error. Raw Response:", text);
              throw new Error("Server returned invalid JSON response");
            }
          })
          .then((data) => {
            setLoading(false);
            if (data.success) {
              showFeedback("success", data.message || "Zmeny boli uložené.");

              if (data.reload) {
                setTimeout(() => window.location.reload(), 1000);
              }
            } else {
              showFeedback(
                "error",
                data.error || "Nastala chyba pri ukladaní.",
              );
            }
          })
          .catch((error) => {
            setLoading(false);
            console.error("AJAX Error:", error);
            let errMsg = "Počas komunikácie so serverom došlo k chybe. ";
            if (error.message.includes("Failed to fetch")) {
                errMsg += "Skontrolujte, či nahrávané súbory nie sú príliš veľké (napr. nad 5MB celkovo).";
            }
            showFeedback("error", errMsg);
          });
      });
      if (!window._adminSettingsFileListener) {
        window._adminSettingsFileListener = true;
        document.addEventListener("change", function (e) {
          if (
            e.target.tagName === "INPUT" &&
            e.target.type === "file" &&
            e.target.closest(".dash-input-group")
          ) {
            const group = e.target.closest(".dash-input-group");
            const previewImg = group.querySelector(".js-media-preview");
            const previewIcon = group.querySelector(".js-media-icon");

            if (previewImg && e.target.files && e.target.files[0]) {
              const reader = new FileReader();
              reader.onload = function (evt) {
                previewImg.src = evt.target.result;
                previewImg.style.display = "block";
                if (previewIcon) previewIcon.style.display = "none";
              };
              reader.readAsDataURL(e.target.files[0]);
            }
          }
        });
      }
    }
  }
  document.addEventListener('DOMContentLoaded', function () {
    const coreIds = ['mod_booking', 'mod_catalog', 'mod_website'];
    const allSwitches = document.querySelectorAll('.form-check-input[type="checkbox"][id^="mod_"]');

    function updateCardUi(checkbox) {
        const card = checkbox.closest('.card');
        if (!card) return;

        const isChecked = checkbox.checked;
        const iconDiv = card.querySelector('.rounded-3');
        const badge = card.querySelector('.badge');

        if (coreIds.includes(checkbox.id)) {
            if (isChecked) {
                card.classList.remove('border-light-subtle');
                card.classList.add('border', 'border-2', 'border-primary');
                if (iconDiv) {
                    iconDiv.classList.remove('bg-light', 'text-secondary');
                    iconDiv.classList.add('bg-primary', 'text-white');
                }
                if (badge) {
                    badge.className = 'badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1 small';
                    badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> Aktívne';
                }
            } else {
                card.classList.remove('border', 'border-2', 'border-primary');
                card.classList.add('border', 'border-light-subtle');
                if (iconDiv) {
                    iconDiv.classList.remove('bg-primary', 'text-white');
                    iconDiv.classList.add('bg-light', 'text-secondary');
                }
                if (badge) {
                    badge.className = 'badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small';
                    badge.innerHTML = '<i class="fas fa-pause-circle me-1"></i> Vypnuté';
                }
            }
        } else {
            if (iconDiv) {
                if (isChecked) {
                    iconDiv.classList.remove('bg-light', 'text-secondary');
                    iconDiv.classList.add('bg-primary', 'text-white');
                } else {
                    iconDiv.classList.remove('bg-primary', 'text-white');
                    iconDiv.classList.add('bg-light', 'text-secondary');
                }
            }
        }
    }

    allSwitches.forEach(function (sw) {
        sw.addEventListener('change', function () {
            // Check invariant for core products
            if (coreIds.includes(sw.id) && !sw.checked) {
                const anyCoreChecked = coreIds.some(function (id) {
                    const el = document.getElementById(id);
                    return el && el.checked;
                });

                if (!anyCoreChecked) {
                    sw.checked = true;
                    alert('Aspoň jeden z 3 hlavných produktov (Online Rezervácie, Profil v katalógu alebo Webová stránka) musí zostať aktívny.');
                    return;
                }
            }

            updateCardUi(sw);
        });
    });
});

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initLavdinAdminSettings);
  } else {
    initLavdinAdminSettings();
  }
  window.addEventListener("lavdin:pageLoaded", initLavdinAdminSettings);
})();
