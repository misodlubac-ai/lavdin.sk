/**
 * Dashboard Enhancements Logic
 * Handles Command Palette, Toasts, and UI interactions
 */
(function () {
  "use strict";

  const initDashboardEnhancements = () => {
    // Cleanup stale command palette from previous AJAX navigation
    const existingModal = document.getElementById('commandPaletteModal');
    if (existingModal) {
      const inst = (typeof bootstrap !== 'undefined') ? bootstrap.Modal.getInstance(existingModal) : null;
      if (inst) inst.dispose();
      existingModal.remove();
    }
    // 1. Command Palette (Ctrl+K or Cmd+K)
    const path = window.location.pathname;
    let links = '';
    
    if (path.startsWith('/admin')) {
        links = `
            <div class="px-4 py-2 small fw-bold text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Rýchle akcie</div>
            <div class="cmd-item" data-href="/admin/book_manual"><i class="fas fa-plus text-success"></i> Nový termín</div>
            <div class="cmd-item" data-href="/admin/settings?view=services"><i class="fas fa-concierge-bell text-info"></i> Správa služieb</div>
            <div class="cmd-item" data-href="/admin/settings?view=hours"><i class="fas fa-clock text-warning"></i> Otváracie hodiny</div>
            <div class="px-4 py-2 small fw-bold text-muted text-uppercase mt-2" style="font-size: 0.7rem; letter-spacing: 1px;">Navigácia</div>
            <div class="cmd-item" data-href="/admin/reservations"><i class="fas fa-calendar-check text-primary"></i> Všetky rezervácie</div>
            <div class="cmd-item" data-href="/admin/settings"><i class="fas fa-cog text-secondary"></i> Nastavenia</div>
        `;
    } else if (path.startsWith('/user')) {
        links = `
            <div class="px-4 py-2 small fw-bold text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Rýchle akcie</div>
            <div class="cmd-item" data-href="/katalog"><i class="fas fa-search text-primary"></i> Nájsť salón</div>
            <div class="cmd-item" data-href="/user/?view=reservations"><i class="fas fa-calendar-check text-success"></i> Moje rezervácie</div>
            <div class="px-4 py-2 small fw-bold text-muted text-uppercase mt-2" style="font-size: 0.7rem; letter-spacing: 1px;">Navigácia</div>
            <div class="cmd-item" data-href="/user/?view=settings"><i class="fas fa-user-cog text-info"></i> Nastavenia profilu</div>
            <div class="cmd-item" data-href="/user/"><i class="fas fa-home text-secondary"></i> Domov</div>
        `;
    } else if (path.startsWith('/vendor')) {
        links = `
            <div class="px-4 py-2 small fw-bold text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Rýchle akcie</div>
            <div class="cmd-item" data-href="/vendor/reservations"><i class="fas fa-calendar-check text-success"></i> Rezervácie</div>
            <div class="cmd-item" data-href="/vendor/clients"><i class="fas fa-users text-info"></i> Klienti</div>
            <div class="px-4 py-2 small fw-bold text-muted text-uppercase mt-2" style="font-size: 0.7rem; letter-spacing: 1px;">Navigácia</div>
            <div class="cmd-item" data-href="/vendor/settings"><i class="fas fa-cog text-secondary"></i> Nastavenia</div>
            <div class="cmd-item" data-href="/vendor/profile"><i class="fas fa-id-card text-primary"></i> Profil</div>
        `;
    } else {
        links = `
            <div class="px-4 py-2 small fw-bold text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 1px;">Navigácia</div>
            <div class="cmd-item" data-href="/"><i class="fas fa-home text-primary"></i> Domov</div>
            <div class="cmd-item" data-href="/katalog"><i class="fas fa-search text-success"></i> Katalóg</div>
        `;
    }

    const cmdPaletteHTML = `
        <div class="modal fade" id="commandPaletteModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <input type="text" id="commandPaletteInput" class="form-control" placeholder="Hľadať v menu a rýchlych akciách..." autocomplete="off">
                    <div id="commandPaletteResults" class="py-2">
                        ${links}
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML("beforeend", cmdPaletteHTML);

    const cmdModal = new bootstrap.Modal(
      document.getElementById("commandPaletteModal"),
    );
    const cmdInput = document.getElementById("commandPaletteInput");
    const cmdResults = document.getElementById("commandPaletteResults");

    // Keyboard Shortcut Listeners
    document.addEventListener("keydown", (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key === "k") {
        e.preventDefault();
        cmdModal.show();
      }
    });

    document
      .getElementById("commandPaletteModal")
      .addEventListener("shown.bs.modal", () => {
        cmdInput.focus();
      });

    document
      .getElementById("commandPaletteModal")
      .addEventListener("hidden.bs.modal", () => {
        cmdInput.value = "";
      });

    // Handle Clicks
    cmdResults.addEventListener("click", (e) => {
      const item = e.target.closest(".cmd-item");
      if (item && item.dataset.href) {
        window.location.href = item.dataset.href;
      }
    });

    // Optional: Search logic (mocked for now, can be hooked to API)
    cmdInput.addEventListener("input", (e) => {
      const query = e.target.value.toLowerCase();
      const items = cmdResults.querySelectorAll(".cmd-item");
      items.forEach((item) => {
        const text = item.textContent.toLowerCase();
        if (text.includes(query)) {
          item.style.display = "flex";
        } else {
          item.style.display = "none";
        }
      });
    });

    // Navbar icon binding
    const searchIcons = document.querySelectorAll(".cmd-palette-trigger");
    searchIcons.forEach((icon) => {
      icon.addEventListener("click", (e) => {
        e.preventDefault();
        cmdModal.show();
      });
    });

    // 2. Toast Notifications
    const initToasts = () => {
      const toastContainer = document.createElement("div");
      toastContainer.className =
        "toast-container position-fixed bottom-0 end-0 p-3";
      toastContainer.style.zIndex = "1080";
      document.body.appendChild(toastContainer);

      window.showToast = (message, type = "info", title = "Oznámenie") => {
        if (!document.body.contains(toastContainer)) {
          document.body.appendChild(toastContainer);
        }
        
        const id = "toast-" + Date.now();
        let icon = "fa-info-circle text-info";
        if (type === "success") icon = "fa-check-circle text-success";
        if (type === "warning") icon = "fa-exclamation-triangle text-warning";
        if (type === "danger") icon = "fa-times-circle text-danger";

        const toastHTML = `
                <div id="${id}" class="toast align-items-center text- border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="toast-header border-0 pb-0">
                        <i class="fas ${icon} me-2"></i>
                        <strong class="me-auto" style="color: var(--color-text-main);">${title}</strong>
                        <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                    <div class="toast-body pt-1 pb-3 px-3" style="color: var(--color-text-muted); font-size: 0.9rem;">
                        ${message}
                    </div>
                </div>
            `;
        toastContainer.insertAdjacentHTML("beforeend", toastHTML);
        const toastEl = document.getElementById(id);
        if (!toastEl) return;
        
        const bsToast = new bootstrap.Toast(toastEl, {
          autohide: true,
          delay: 5000,
        });
        bsToast.show();

        toastEl.addEventListener("hidden.bs.toast", () => {
          toastEl.remove();
        });
      };
    };

    initToasts();

    // Patch window.updateResStatus to use toasts
    if (window.updateResStatus) {
      const originalUpdate = window.updateResStatus;
      // UPDATE 2 [CODE-UI-TEMPLATE-001]: template interpolation below must not be escaped; users otherwise see the literal ${...} expression.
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
            (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || "",
          );

          // Show optimistic UI update or loading toast
          // UPDATE 2 [CODE-UI-TEMPLATE-001]: same interpolation fix applies to the toast message.
          window.showToast(
            `Aktualizujem stav rezervácie na ${statusLabels[status] || status}...`,
            "info",
            "Spracováva sa",
          );

          const response = await fetch("/api/update_reservation_status", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: formData,
          });
          const result = await response.json();
          if (result.success) {
            window.showToast(
              "Stav rezervácie bol úspešne zmenený.",
              "success",
              "Úspech",
            );
            setTimeout(() => location.reload(), 800);
          } else {
            window.showToast("Chyba: " + result.error, "danger", "Chyba");
          }
        } catch (e) {
          window.showToast(
            "Chyba pri aktualizácii stavu.",
            "danger",
            "Chyba servera",
          );
        }
      };
    }
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDashboardEnhancements);
  } else {
    initDashboardEnhancements();
  }

  window.addEventListener('lavdin:pageLoaded', initDashboardEnhancements);
})();

/*
LAVDIN UPDATE 1+2 — ARCHÍV PÔVODNÉHO KÓDU (NEAKTÍVNY)
Zdroj: pôvodný Archive.zip.
Účel: zachovať presný odstránený/nahradený kód spolu s dôvodom zmeny pre ručné rozhodnutie programátora.
Aktívny kód sa nachádza vyššie v súbore; tento archív je NEAKTÍVNY a nesmie sa automaticky obnovovať.
Pri návrate starého kódu treba najprv odstrániť alebo zosúladiť aktuálnu náhradu, aby nevznikla duplicitná logika.

--- OLD-CODE HUNK 001 | REPLACED | Archive.zip lines 188-188 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [CODE-UI-TEMPLATE-001]: template interpolation below must not be escaped; users otherwise see the literal ${...} expression.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 189-189.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
            `Naozaj chcete zmeniť stav na \${statusLabels[status] || status}?`,
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 002 | REPLACED | Archive.zip lines 203-203 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [CODE-UI-TEMPLATE-001]: same interpolation fix applies to the toast message.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 205-205.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
            `Aktualizujem stav rezervácie na \${statusLabels[status] || status}...`,
----- END ORIGINAL CODE -----

*/
