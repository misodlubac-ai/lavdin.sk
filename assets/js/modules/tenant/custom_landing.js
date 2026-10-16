class LavdinLandingManager {
  constructor() {
    this.utils = {
      escapeHtml: (str) => {
        if (!str) return "";
        return String(str)
          .replace(/&/g, "&amp;")
          .replace(/</g, "&lt;")
          .replace(/>/g, "&gt;")
          .replace(/"/g, "&quot;")
          .replace(/'/g, "&#039;");
      },
      resolveMediaPath: (path) => {
        if (!path) return "";
        if (
          path.startsWith("http://") ||
          path.startsWith("https://") ||
          path.startsWith("/")
        )
          return path;
        return path.startsWith("assets/")
          ? "/" + path
          : "/app/client/admin/" + path;
      },
      formatReviewsCount: (count) => {
        if (count == null || count === "") return "";
        count = String(count).trim();
        return /[a-zA-Z]/.test(count) ? count : `(${count} recenzii)`;
      },
      formatStars: (rating) => {
        const max = Math.max(0, Math.min(5, parseInt(rating, 10) || 0));
        return Array(5)
          .fill(0)
          .map((_, i) => `<i class="${i < max ? "fas" : "far"} fa-star"></i>`)
          .join("");
      },
      formatReviewName: (review) => {
        if (review?.name?.trim()) return review.name.trim();
        if (review?.email) return String(review.email).split("@")[0];
        return "Zákazník";
      },
      formatReviewInitials: (name) => {
        const parts = String(name || "")
          .trim()
          .split(/\s+/)
          .filter(Boolean);
        if (parts.length) {
          return parts
            .slice(0, 2)
            .map((p) => p[0].toUpperCase())
            .join("");
        }
        return "??";
      },
      getAuthValue: (key) => {
        let val;
        try {
          val = localStorage.getItem(key) || sessionStorage.getItem(key);
        } catch (e) {
          val = sessionStorage.getItem(key);
        }

        if (!val) {
          if (key === "logged_user_id") return window.LOGGED_USER_ID || null;
          if (key === "logged_user_name")
            return window.LOGGED_USER_NAME || null;
        }
        return val;
      },
      setAuthValue: (key, value) => {
        try {
          localStorage.setItem(key, value);
        } catch (e) {}
        try {
          sessionStorage.setItem(key, value);
        } catch (e) {}
      },
      removeAuthValue: (key) => {
        try {
          localStorage.removeItem(key);
        } catch (e) {}
        try {
          sessionStorage.removeItem(key);
        } catch (e) {}
      },
    };

    this.init();
  }

  init() {
    if (!window.location.hostname.startsWith("panel.")) {
      if (document.body.classList.contains("tenant-page")) {
        if (window.LavdinLoader) window.LavdinLoader.hide();
      } else {
        this.hydrateProfile();
      }
      this.initNewsletter();
      this.initUserMenu();
    }
    this.bindGlobalEvents();
  }

  updateActionBtnUI(btn, isActive, type) {
    if (!btn) return;
    const icon = btn.querySelector("i");
    const span = btn.querySelector("span");

    if (type === "favorite") {
      btn.classList.toggle("is-favorite", isActive);
      if (icon)
        icon.className = isActive
          ? "fas fa-heart text-danger me-2"
          : "far fa-heart me-2";
      if (span)
        span.textContent = isActive
          ? "Odobrať z obľúbených"
          : "Pridať do obľúbených";
    } else {
      btn.classList.toggle("is-contact", isActive);
      if (icon)
        icon.className = isActive
          ? "fas fa-address-book text-primary me-2"
          : "far fa-address-book me-2";
      if (span) span.textContent = isActive ? "V kontaktoch" : "Kontakty";
      btn.style.background = isActive ? "rgba(37, 99, 235, 0.1)" : "";
      btn.style.borderColor = isActive ? "rgba(37, 99, 235, 0.5)" : "";
    }
  }

  async hydrateProfile() {
    try {
      const res = await fetch("/api/company/profile", {
        credentials: "include",
      });
      const data = await res.json();

      if (window.LavdinLoader) window.LavdinLoader.hide();
      if (!data?.success || !data.data) return;

      const profile = data.data;
      const companyId = profile.company_id || profile.id;

      const setText = (selector, text) => {
        document
          .querySelectorAll(selector)
          .forEach((el) => (el.textContent = text || ""));
      };

      setText("#properties_hero_name", profile.hero_title);
      setText(".hero-text h1", profile.hero_title);
      setText(".hero-text .badge", profile.hero_badge);
      setText(".hero-description", profile.hero_description);
      setText(".rating .rating-text", profile.hero_rating);
      setText(
        ".review-count",
        this.utils.formatReviewsCount(profile.hero_reviews_count),
      );
      setText(".about-left h3", profile.about_title);
      setText(".services .section-label", profile.services_label);
      setText(".services h2", profile.services_title);

      const mapEl = document.getElementById("company-map");
      if (mapEl && profile.contact_address) {
        mapEl.style.display = "block";
        mapEl.src = `https://maps.google.com/maps?q=${encodeURIComponent(profile.contact_address)}&t=&z=13&ie=UTF8&iwloc=&output=embed`;
      }

      document.querySelectorAll("[data-editable-field]").forEach((el) => {
        const field = el.getAttribute("data-editable-field");
        if (profile[field]) {
          const val = this.utils.escapeHtml(profile[field]);
          el.innerHTML =
            field.includes("text") || field.includes("address")
              ? val.replace(/\n/g, "<br>")
              : val;
        }
      });

      if (profile.hero_title) document.title = profile.hero_title + " - Lavdin";

      const heroImg = profile.banner_image || profile.hero_image;
      if (heroImg) {
        const imgEl = document.querySelector(".hero-image");
        if (imgEl) imgEl.src = this.utils.resolveMediaPath(heroImg);
      }

      this.renderContactHours(profile.contact_hours);
      this.checkCrmStatus(companyId);
      this.renderShowcase(companyId);
      this.renderReviews(companyId);
      this.fetchEmployees(companyId);
    } catch (e) {
      if (window.LavdinLoader) window.LavdinLoader.hide();
      console.error("Profile hydration failed", e);
    }
  }

  renderContactHours(rawHours) {
    if (!rawHours) return;

    let hoursList = null;
    if (typeof rawHours === "string") {
      hoursList = rawHours
        .split(/\r?\n/)
        .map((row) => row.trim())
        .filter(Boolean)
        .map((row) => {
          const parts = row.split(/\s+/);
          return parts.length < 2
            ? { label: row, time: "" }
            : { label: parts.shift(), time: parts.join(" ") };
        });
    } else {
      const daysMap = {
        1: "Pondelok",
        2: "Utorok",
        3: "Streda",
        4: "Štvrtok",
        5: "Piatok",
        6: "Sobota",
        7: "Nedeľa",
        monday: "Pondelok",
        tuesday: "Utorok",
        wednesday: "Streda",
        thursday: "Štvrtok",
        friday: "Piatok",
        saturday: "Sobota",
        sunday: "Nedeľa",
      };
      const items = [];
      [
        "monday",
        "tuesday",
        "wednesday",
        "thursday",
        "friday",
        "saturday",
        "sunday",
        "1",
        "2",
        "3",
        "4",
        "5",
        "6",
        "7",
      ].forEach((key) => {
        if (Object.prototype.hasOwnProperty.call(rawHours, key)) {
          const val = rawHours[key];
          if (!val) return;
          if (typeof val === "string") {
            items.push({ label: daysMap[key] || key, time: val });
          } else {
            const tStart = val.start || val.open || val.from || "";
            const tEnd = val.end || val.close || val.to || "";
            if (tStart || tEnd) {
              items.push({
                label: daysMap[key] || key,
                time: tStart && tEnd ? `${tStart}-${tEnd}` : tStart || tEnd,
              });
            }
          }
        }
      });
      hoursList = items.length ? items : null;
    }

    if (hoursList) {
      document
        .querySelectorAll(".contact .hours-list, footer .hours-list")
        .forEach((container) => {
          container.innerHTML = hoursList
            .map((item) => {
              let t = item.time || "";
              if (t.includes("-")) {
                const parts = t.split("-").map((p) => p.trim());
                if (parts.length >= 2) {
                  t = `${parts[0]} <span class="hours-divider"></span> ${parts.slice(1).join("-")}`;
                }
              }
              return `<div class="hours-row"><span>${item.label}</span><span class="hours-time">${t}</span></div>`;
            })
            .join("");
        });
    }
  }

  checkCrmStatus(companyId) {
    if (!this.utils.getAuthValue("logged_user_id") || !companyId) return;

    ["favorite", "contact"].forEach((type) => {
      const btn = document.querySelector(
        type === "favorite" ? ".btn-favorite" : ".btn-contact",
      );
      if (!btn) return;

      const endpoint =
        type === "favorite" ? "/api/crm/is-favorite" : "/api/crm/is-contact";
      fetch(`${endpoint}?company_id=${encodeURIComponent(companyId)}`, {
        credentials: "include",
      })
        .then((res) => res.json())
        .then((data) => {
          const isActive =
            data?.success &&
            data.data &&
            (data.data.is_favorite || data.data.is_contact);
          this.updateActionBtnUI(btn, !!isActive, type);
        })
        .catch(() => {});
    });
  }

  async renderShowcase(companyId) {
    const grid = document.getElementById("showcase-services-grid");
    const container = document.getElementById("showcase-services-container");

    if (!grid) return;

    if (container) container.classList.remove("d-none");

    if (grid.children.length === 0) {
      grid.innerHTML = Array(3)
        .fill(0)
        .map(
          () => `
                <div class="col-md-4 mb-4">
                    <div class="glass-reborn p-3 h-100">
                        <div class="skeleton mb-3" style="height: 200px; border-radius: 5px;"></div>
                        <div class="skeleton skeleton-text mb-2"></div>
                        <div class="skeleton skeleton-text w-50 mb-3"></div>
                        <div class="skeleton" style="height: 48px; border-radius: 5px;"></div>
                    </div>
                </div>
            `,
        )
        .join("");

      try {
        const url =
          "/api/company/showcase" +
          (companyId ? "?company=" + encodeURIComponent(companyId) : "");
        const res = await fetch(url, { credentials: "include" });
        const data = await res.json();

        const items = Array.isArray(data)
          ? data
          : data?.data && Array.isArray(data.data)
            ? data.data
            : [];

        if (items.length) {
          if (container) container.classList.remove("d-none");
          grid.innerHTML = items
            .map(
              (item) => `
                        <div class="col-md-4 mb-4">
                            <div class="glass-reborn h-100 overflow-hidden border-0 shadow-sm transition-all hover-translate-up d-flex flex-column">
                                <div class="service-img-wrapper" style="height: 200px; overflow: hidden; flex-shrink: 0;">
                                    <img src="${this.utils.resolveMediaPath(item.image_url) || "https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=400&q=80"}" alt="${this.utils.escapeHtml(item.title) || ""}" style="width: 100%; height: 100%; object-fit: cover;">
                                </div>
                                <div class="service-content p-4 d-flex flex-column">
                                    <h4 class="fw-bold mb-2 text-main" style="font-family: var(--font-heading);">${this.utils.escapeHtml(item.title) || "Služba"}</h4>
                                    ${item.subtitle ? `<div class="text-muted mb-3 small fw-medium">${this.utils.escapeHtml(item.subtitle)}</div>` : ""}
                                    ${item.description ? `<p class="text-muted mb-4 small line-clamp-3">${this.utils.escapeHtml(item.description)}</p>` : ""}
                                    <div class="service-footer mt-auto">
                                        ${item.price ? `<div class="fw-bold text-main fs-5">${this.utils.escapeHtml(item.price)}</div>` : ""}
                                        <a href="${companyId ? "/booking?company=" + encodeURIComponent(companyId) : "/booking"}" class="btn-reborn btn-reborn-primary w-100 py-3">Rezervovať</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `,
            )
            .join("");
        } else {
          if (container) container.classList.add("d-none");
          grid.innerHTML = "";
        }
      } catch (e) {
        console.error("Error loading showcase", e);
        grid.innerHTML = "";
      }
    }
  }

    async renderReviews(companyId) {
    // Replaced with PHP SSR entirely
  }
  async fetchEmployees(companyId) {
    const select = document.getElementById("booking-employee");
    const dateInput = document.getElementById("booking-date");

    if (!select || !companyId) return;
    if (dateInput) dateInput.value = new Date().toISOString().split("T")[0];

    try {
      const res = await fetch(
        "/api/company/employees?company_id=" + encodeURIComponent(companyId),
      );
      const data = await res.json();

      if (data.success && data.data?.length) {
        select.innerHTML =
          '<option value="">Vyberte špecialistu...</option>' +
          data.data
            .map(
              (emp) =>
                `<option value="${emp.id}">${emp.firstname} ${emp.lastname}</option>`,
            )
            .join("");
      }
    } catch (e) {}
  }

  initNewsletter() {
    const form = document.querySelector(".newsletter-form");
    if (!form) return;

    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const input = form.querySelector(".newsletter-input");
      const email = input?.value.trim();

      let msgEl = form.querySelector(".newsletter-message");
      if (!msgEl) {
        msgEl = document.createElement("div");
        msgEl.className = "newsletter-message mt-2 small";
        form.appendChild(msgEl);
      }

      if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        try {
          const res = await fetch("/api/marketing/subscribe", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
              email: email,
              csrf_token: (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || "",
            }),
          });
          const data = await res.json();

          msgEl.textContent = data?.success
            ? data.data?.message || "Ďakujeme!"
            : data?.error || "Zlyhalo.";
          msgEl.style.color = data?.success
            ? "var(--success)"
            : "var(--danger)";

          if (data?.success && input) input.value = "";
        } catch (err) {
          msgEl.textContent = "Nepodarilo sa odoslať.";
          msgEl.style.color = "var(--danger)";
        }
      } else {
        msgEl.textContent = "Zadajte platný email.";
        msgEl.style.color = "var(--danger)";
      }
    });
  }

  initUserMenu() {
    const userId = this.utils.getAuthValue("logged_user_id");
    const userName = this.utils.getAuthValue("logged_user_name");

    const menu = document.getElementById("user-menu");
    if (menu) {
      menu.style.cursor = "pointer";
      const nameEl = document.getElementById("user-name");
      if (nameEl) {
        nameEl.textContent = userId
          ? "VITAJ, " + (userName || "Používateľ")
          : "PRIHLÁSIŤ SA";
      }
    }

    const logoutBtn = document.querySelector(".logout-btn");
    if (logoutBtn) logoutBtn.style.display = userId ? "" : "none";
  }

  async handleActionClick(btn, type, companyId) {
    if (!this.utils.getAuthValue("logged_user_id")) {
      this.utils.setAuthValue("redirect_after_login", window.location.href);
      window.location.href = "/login";
      return;
    }

    const icon = btn.querySelector("i");
    const origClass = icon?.className;
    if (icon) icon.className = "fas fa-spinner fa-spin me-2";

    try {
      const endpoint =
        type === "favorite"
          ? "/api/crm/toggle-favorite"
          : "/api/crm/toggle-contact";
      const res = await fetch(endpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          company_id: companyId,
          csrf_token: (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || "",
        }),
      });

      if (!res.ok) throw new Error("HTTP error! status: " + res.status);

      const data = await res.json();

      if (data?.success) {
        this.updateActionBtnUI(btn, data.data.status === "added", type);
      } else {
        console.error("Action failed:", data?.error || "Unknown error");
        if (icon) icon.className = origClass;
        alert(data?.error || "Operácia zlyhala. Skúste to prosím znova.");
      }
    } catch (e) {
      console.error("Fetch error for action:", e);
      if (icon) icon.className = origClass;
      alert(
        "Nepodarilo sa pripojiť k serveru. Skontrolujte prosím internetové pripojenie.",
      );
    }
  }

  async loadUserOrders() {
    const userId = this.utils.getAuthValue("logged_user_id");
    if (!userId) return;

    const panel = document.getElementById("orders-panel");
    const overlay = document.getElementById("orders-overlay");
    const list = document.getElementById("orders-list");

    if (panel && overlay && list) {
      panel.style.display = "block";
      overlay.style.display = "block";

      list.innerHTML =
        '<div class="text-center p-3 text-muted">Načítavam...</div>';

      try {
        const res = await fetch(
          "/api/reservation/my?user_id=" + encodeURIComponent(userId),
          { credentials: "include" },
        );
        const data = await res.json();

        if (data?.success && data.data?.length) {
          list.innerHTML = data.data
            .map(
              (order) => `
                        <div class="order-card p-3 mb-2 border rounded-3">
                            <div class="fw-bold">${this.utils.escapeHtml(order.name) || "Služba"}</div>
                            <div class="text-muted small">${order.smallest_date || ""}${(order.smallest_start_time || "").slice(0, 5) ? " o " + (order.smallest_start_time || "").slice(0, 5) : ""}</div>
                        </div>
                    `,
            )
            .join("");
        } else {
          list.innerHTML =
            '<div class="text-muted p-3 text-center">Žiadne objednávky.</div>';
        }
      } catch (e) {
        list.innerHTML =
          '<div class="text-danger p-3 text-center">Nepodarilo sa načítať.</div>';
      }
    }
  }

  async searchBookingSlots(btn) {
    const companyId = document.getElementById("booking-company-id")?.value;
    const employeeId = document.getElementById("booking-employee")?.value;
    const dateStr = document.getElementById("booking-date")?.value;

    const grid = document.getElementById("booking-slots-grid");
    const container = document.getElementById("booking-slots-container");

    if (!employeeId || !dateStr) {
      alert("Vyberte špecialistu a dátum.");
      return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    if (container) container.style.display = "block";
    if (grid)
      grid.innerHTML =
        '<div class="d-flex w-100 py-3 text-muted">Hľadám...</div>';

    try {
      const res = await fetch(
        `/api/reservation/available-slots?employee_id=${encodeURIComponent(employeeId)}&date=${encodeURIComponent(dateStr)}&duration=60`,
      );
      const data = await res.json();

      if (grid) {
        if (data.success && data.data?.slots?.length) {
          grid.innerHTML = data.data.slots
            .map(
              (slot) => `
                        <a href="/booking?company=${encodeURIComponent(companyId)}&employee=${encodeURIComponent(employeeId)}&date=${encodeURIComponent(dateStr)}&time=${encodeURIComponent(slot)}" class="btn btn-outline-primary border-2 fw-bold text-decoration-none" style="width: 80px;">${slot}</a>
                    `,
            )
            .join("");
        } else {
          grid.innerHTML =
            '<div class="d-flex w-100 py-3 text-muted">Žiadne voľné termíny.</div>';
        }
      }
    } catch (e) {
      if (grid)
        grid.innerHTML =
          '<div class="text-danger w-100 py-3 text-center">Chyba.</div>';
    } finally {
      btn.disabled = false;
      btn.innerHTML = "Hľadať";
    }
  }

  bindGlobalEvents() {
    document.addEventListener("click", (e) => {
      // Orders Menu toggle
      if (e.target.closest("#user-menu")) {
        this.loadUserOrders();
      }

      // Orders Menu close
      if (
        e.target.closest("#orders-close") ||
        e.target.closest("#orders-overlay")
      ) {
        const panel = document.getElementById("orders-panel");
        const overlay = document.getElementById("orders-overlay");
        if (panel) panel.style.display = "none";
        if (overlay) overlay.style.display = "none";
      }

      // Logout
      if (e.target.closest(".logout-btn")) {
        [
          "logged_user_id",
          "logged_user_name",
          "logged_user_surname",
          "redirect_after_login",
        ].forEach(this.utils.removeAuthValue);
        window.location.href = "/login/";
      }

      // Booking Search
      const searchBtn = e.target.closest("#booking-search-btn");
      if (searchBtn) {
        this.searchBookingSlots(searchBtn);
      }

      // Edit Sidebar toggles
      const toggleEditBtn = e.target.closest("#toggleEditMode");
      const closeEditBtn = e.target.closest("#editModeClose");
      const sidebar = document.getElementById("editModeSidebar");

      if (toggleEditBtn && sidebar) {
        const isShowing = sidebar.classList.toggle("show");
        document.body.classList.toggle("edit-sidebar-active", isShowing);
        toggleEditBtn.classList.toggle("btn-active", isShowing);
        toggleEditBtn.innerHTML = isShowing
          ? '<i class="fas fa-times me-2"></i> ZAVRIEŤ ÚPRAVY'
          : '<i class="fas fa-edit me-2"></i> REŽIM ÚPRAV';
      }

      if (closeEditBtn && sidebar) {
        sidebar.classList.remove("show");
        document.body.classList.remove("edit-sidebar-active");
        const mainToggle = document.getElementById("toggleEditMode");
        if (mainToggle) {
          mainToggle.classList.remove("btn-active");
          mainToggle.innerHTML = '<i class="fas fa-edit me-2"></i> REŽIM ÚPRAV';
        }
      }
    });
  }
}

// Instantiate and expose globally to retain backward compatibility where needed
window.LavdinLandingInstance = new LavdinLandingManager();
window.LavdinLanding = {
  hydrateProfile: () => window.LavdinLandingInstance.hydrateProfile(),
  initNewsletter: () => window.LavdinLandingInstance.initNewsletter(),
  initUserMenu: () => window.LavdinLandingInstance.initUserMenu(),
  handleActionClick: (btn, type, companyId) =>
    window.LavdinLandingInstance.handleActionClick(btn, type, companyId),
  Utils: window.LavdinLandingInstance.utils,
};
