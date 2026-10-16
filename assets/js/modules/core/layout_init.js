/**
 * Lavdin Consolidated Layout Initialization
 * ─────────────────────────────────────────────
 * SPA-Safe: Uses event delegation, prevents duplicate intervals,
 * and seamlessly re-applies layout states during AJAX transitions.
 */
(function () {
  "use strict";

  // ─── 1. STATE INITIALIZATION (Runs on load and AJAX swaps) ───
  const initLayoutState = () => {
    // Sidebar Collapse State
    if (localStorage.getItem("lavdin_sidebar_collapsed") === "true") {
      document.body.classList.add("sidebar-collapsed");
    } else {
      document.body.classList.remove("sidebar-collapsed");
    }

    // Theme Sync (document.body with document.documentElement)
    const htmlCls = document.documentElement.classList;
    if (htmlCls.contains("dark-theme")) {
      document.body.classList.replace("light-theme", "dark-theme") || document.body.classList.add("dark-theme");
    } else if (htmlCls.contains("light-theme")) {
      document.body.classList.replace("dark-theme", "light-theme") || document.body.classList.add("light-theme");
    }

    // Superadmin Toolbox State
    const saToolbox = document.getElementById("superadminFloatingToolbox");
    if (saToolbox) {
      if (localStorage.getItem("sa_floating_toolbox") === "1") {
        saToolbox.classList.add("active");
      } else {
        saToolbox.classList.remove("active");
      }
    }
  };

  // ─── 2. GLOBAL EVENT BINDINGS (Runs exactly ONCE) ───
  if (!window._lavdinLayoutBound) {
    // --- Global Click Delegation ---
    document.addEventListener("click", function (e) {
      // 1. Newsletter Focus (Footer)
      if (e.target.closest("#newsletterFocusLink")) {
        const input = document.querySelector(".newsletter-input");
        if (input) input.focus();
      }

      // 2. Mobile Nav Bottom Toggles (CSP Fix)
      const mobileBottomToggle = e.target.closest(
        "#nav-toggle-mobile-bottom, #nav-toggle-mobile-bottom-guest",
      );
      if (mobileBottomToggle) {
        if (!mobileBottomToggle.hasAttribute("data-sidebar-toggle")) {
          document.getElementById("nav-toggle")?.click();
        }
      }

      // 3. Desktop Sidebar Toggle
      const sidebarToggle = e.target.closest(
        '[data-desktop-sidebar-toggle="sidebar"]',
      );
      if (sidebarToggle) {
        e.preventDefault();
        e.stopPropagation();
        document.body.classList.toggle("sidebar-collapsed");
        localStorage.setItem(
          "lavdin_sidebar_collapsed",
          document.body.classList.contains("sidebar-collapsed"),
        );
      }

      // 3. Superadmin Toolbox Toggles
      if (e.target.closest("#saToolboxToggleBtn")) {
        e.preventDefault();
        const tb = document.getElementById("superadminFloatingToolbox");
        if (tb) {
          const newState = !tb.classList.contains("active");
          tb.classList.toggle("active", newState);
          localStorage.setItem("sa_floating_toolbox", newState ? "1" : "0");
        }
      } else if (e.target.closest("#closeSaToolboxBtn")) {
        e.preventDefault();
        const tb = document.getElementById("superadminFloatingToolbox");
        if (tb) {
          tb.classList.remove("active");
          localStorage.setItem("sa_floating_toolbox", "0");
        }
      }

      // 4. Manual Help Modal Trigger (AJAX Fetch)
      const helpTrigger = e.target.closest(".help-trigger[data-manual-page]");
      if (helpTrigger) {
        e.preventDefault();
        const pageId = helpTrigger.getAttribute("data-manual-page");
        const modalEl = document.getElementById("manualHelpModal");
        if (!modalEl) return;

        // Show modal safely
        if (typeof window.openModal === "function") {
          window.openModal("manualHelpModal");
        } else if (typeof bootstrap !== "undefined") {
          try {
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
          } catch (e) {
            console.warn("LAVDIN: Failed to show modal via JS", e);
          }
        }

        // Reset modal content
        const iconEl = document.getElementById("manualHelpModalIcon");
        const titleEl = document.getElementById("manualHelpModalTitle");
        const contentEl = document.getElementById("manualHelpModalContent");

        if (iconEl) iconEl.className = "fas fa-spinner fa-spin fa-xl";
        if (titleEl) titleEl.innerText = "Načítavam...";
        if (contentEl)
          contentEl.innerHTML =
            '<div class="d-flex justify-content-center my-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Načítavam...</span></div></div>';

        // Fetch AJAX Content
        fetch("/api/app/get-manual?page=" + encodeURIComponent(pageId))
          .then((response) => response.json())
          .then((data) => {
            if (data.success) {
              if (iconEl) iconEl.className = data.icon + " fa-xl";
              if (titleEl) titleEl.innerText = data.title;
              if (contentEl) contentEl.innerHTML = data.content;
            } else {
              if (iconEl)
                iconEl.className =
                  "fas fa-exclamation-triangle fa-xl text-danger";
              if (titleEl) titleEl.innerText = "Chyba";
              if (contentEl)
                contentEl.innerHTML =
                  '<div class="alert alert-danger">' +
                  (data.error || "Nastala chyba pri načítavaní manuálu.") +
                  "</div>";
            }
          })
          .catch((err) => {
            console.error("Error fetching manual:", err);
            if (iconEl) iconEl.className = "fas fa-wifi fa-xl text-warning";
            if (titleEl) titleEl.innerText = "Chyba pripojenia";
            if (contentEl)
              contentEl.innerHTML =
                '<div class="alert alert-warning">Nepodarilo sa pripojiť k serveru. Skontrolujte svoje internetové pripojenie.</div>';
          });
      }

      // 5. Mobile Account Panel Toggles
      if (e.target.closest("#mobileUserPillBtn")) {
        e.preventDefault();
        document.getElementById("mobileAccountPanel")?.classList.add("active");
        document
          .getElementById("mobileAccountBackdrop")
          ?.classList.add("active");
        document.body.classList.add("mobile-panel-open");
      }
      if (
        e.target.closest("#mobilePanelCloseBtn") ||
        e.target.closest("#mobileAccountBackdrop")
      ) {
        e.preventDefault();
        document
          .getElementById("mobileAccountPanel")
          ?.classList.remove("active");
        document
          .getElementById("mobileAccountBackdrop")
          ?.classList.remove("active");
        document.body.classList.remove("mobile-panel-open");
      }
      // Close mobile panel if a navigation link inside is clicked (except forms)
      if (
        e.target.closest(".mobile-panel-nav-item") ||
        e.target.closest(".mobile-panel-card") ||
        e.target.closest(".simulate-tier-btn") ||
        (e.target.closest(".mobile-panel-role-btn") &&
          e.target.tagName !== "BUTTON")
      ) {
        setTimeout(() => {
          document
            .getElementById("mobileAccountPanel")
            ?.classList.remove("active");
          document
            .getElementById("mobileAccountBackdrop")
            ?.classList.remove("active");
          document.body.classList.remove("mobile-panel-open");
        }, 150);
      }

      // 6. Unified header search pill (lv-header) → palette / spotlight / katalóg
      const lvSearch = e.target.closest("[data-lv-search]");
      if (lvSearch) {
        e.preventDefault();
        const mode = lvSearch.getAttribute("data-lv-search");
        const palette = document.getElementById("commandPaletteModal");
        const spotlight = document.getElementById("searchEngineModal");
        const target = mode === "palette" && palette ? palette : spotlight;
        if (target && typeof bootstrap !== "undefined") {
          target.addEventListener(
            "shown.bs.modal",
            () => {
              target
                .querySelector('input[name="q"], input[type="search"], input[type="text"]')
                ?.focus();
            },
            { once: true },
          );
          bootstrap.Modal.getOrCreateInstance(target).show();
        } else {
          const fallback = lvSearch.getAttribute("data-lv-fallback");
          if (fallback) window.location.href = fallback;
        }
      }

      // 7. Close lv-drawer after a navigation link tap
      if (e.target.closest("[data-lv-close-nav]")) {
        const drawer = document.getElementById("main-nav");
        if (drawer && drawer.classList.contains("show-menu")) {
          if (window.LavdinUI && typeof window.LavdinUI.toggleSidebar === "function") {
            window.LavdinUI.toggleSidebar(true);
          } else {
            document.getElementById("nav-close")?.click();
          }
        }
      }
    });

    // --- Form Confirmations ---
    document.addEventListener("submit", function (e) {
      const form = e.target;
      if (form && form.classList.contains("confirm-submit")) {
        const msg =
          form.getAttribute("data-confirm-message") ||
          "Naozaj chcete vykonať túto akciu?";
        if (!confirm(msg)) {
          e.preventDefault();
        }
      }
    });

    // --- Image Fallbacks ---
    document.addEventListener(
      "error",
      function (e) {
        if (
          e.target &&
          e.target.tagName === "IMG" &&
          (e.target.classList.contains("logo-img") ||
            e.target.classList.contains("lv-brand__logo"))
        ) {
          e.target.src = "/assets/images/brand/lavdin.webp";
        }
      },
      true,
    );

    // --- Bootstrap Z-Index Fix for Dropdowns in Cards ---
    document.addEventListener("show.bs.dropdown", function (e) {
      const card = e.target.closest(".card");
      if (card) card.style.zIndex = "1050";
    });
    document.addEventListener("hide.bs.dropdown", function (e) {
      const card = e.target.closest(".card");
      if (card) card.style.zIndex = "";
    });

    window._lavdinLayoutBound = true;
  }

  // ─── 3. GLOBAL NOTIFICATIONS POLLING (Interval Management) ───
  if (window.IS_LOGGED_IN) {
    let lastNotificationTotal = -1;
    window.updateGlobalNotifications = () => {
      let resCount = 0,
        chatCount = 0,
        supportCount = 0;

      const resEl = document.querySelector(".res-unread-count-badge");
      if (resEl && resEl.style.display !== "none") {
        resCount = parseInt(resEl.textContent.replace("+", "")) || 0;
      }

      const chatEl = document.querySelector(".unread-count-badge");
      if (chatEl && chatEl.style.display !== "none") {
        chatCount = parseInt(chatEl.textContent.replace("+", "")) || 0;
      }

      const supportEl = document.querySelector(".support-unread-badge");
      if (supportEl && supportEl.style.display !== "none") {
        supportCount = parseInt(supportEl.textContent.replace("+", "")) || 0;
      }

      const historyCount = window.lavdinHistoryUnreadCount || 0;
      const total = resCount + chatCount + supportCount + historyCount;

      if (total === lastNotificationTotal && !window._lavdinForceUpdateGlobalNotifications) return;
      window._lavdinForceUpdateGlobalNotifications = false;
      lastNotificationTotal = total;

      document
        .querySelectorAll(".global-notifications-badge")
        .forEach((badge) => {
          badge.style.transition =
            "transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.3s ease";
          if (total > 0) {
            badge.textContent = total > 99 ? "99+" : total;
            if (badge.style.display === "none" || !badge.style.display) {
              badge.style.opacity = "0";
              badge.style.transform = "scale(0.5)";
              badge.style.display = "inline-block";
              void badge.offsetWidth; // Force reflow
            }
            badge.style.opacity = "1";
            badge.style.transform = "scale(1)";
          } else {
            if (badge.style.display !== "none") {
              badge.style.opacity = "0";
              badge.style.transform = "scale(0.5)";
              setTimeout(() => {
                if (badge.style.opacity === "0") badge.style.display = "none";
              }, 300);
            }
          }
        });
    };

    // CRITICAL FIX: Clear the existing interval before starting a new one
    if (window._lavdinNotificationInterval) {
      clearInterval(window._lavdinNotificationInterval);
    }

    window._lavdinNotificationInterval = setInterval(
      window.updateGlobalNotifications,
      5000,
    );
    window.updateGlobalNotifications(); // Initial sync

    // Device challenge polling logic moved to lavdin_login_confirmation.js
  }

  // ─── INITIALIZATION TRIGGERS ───
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initLayoutState);
  } else {
    initLayoutState();
  }

  // Bind to the SPA engine to re-apply UI states on page swap
  window.addEventListener("lavdin:pageLoaded", initLayoutState);
})();
