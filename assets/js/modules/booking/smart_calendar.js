if (void 0 === window.SmartCalendar) {
  class a {
    constructor(e, t = {}) {
      ((this.container = "string" == typeof e ? document.getElementById(e) : e),
        (this.options = Object.assign(
          {
            companyId: null,
            onDateSelect: null,
            initialMonth: new Date().getMonth() + 1,
            initialYear: new Date().getFullYear(),
            apiBase: "/api/reservation/calendar-availability",
            allowAdminSelection: !1,
          },
          t,
        )),
        (this.currentMonth = this.options.initialMonth),
        (this.currentYear = this.options.initialYear),
        (this.selectedDate = null),
        (this.selectedDates = []),
        (this.data = null),
        (this.elements = {}),
        this.init());
    }
    updateOptions(e) {
      ((this.options = Object.assign(this.options, e)), this.fetchData());
    }
    setSelectedDates(e) {
      ((this.selectedDates = e), this.renderDays());
    }
    init() {
      this.container &&
        (this.renderLayout(), this.cacheElements(), this.fetchData());
    }
    cacheElements() {
      ((this.elements.grid = this.container.querySelector(".cal-grid")),
        (this.elements.title =
          this.container.querySelector(".cal-month-title")),
        (this.elements.prevBtn = this.container.querySelector(".prev-month")),
        (this.elements.nextBtn = this.container.querySelector(".next-month")));
    }
    renderLayout() {
      var e = ["Po", "Ut", "St", "Št", "Pi", "So", "Ne"]
        .map((e) => `<div class="cal-day-label">${e}</div>`)
        .join("");
      ((this.container.innerHTML = `
      <div class="lavdin-calendar-wrapper">
        <div class="cal-header">
          <button type="button" class="cal-nav-btn prev-month" aria-label="Predchádzajúci mesiac">
            <i class="fas fa-chevron-left"></i>
          </button>
          <h5 class="cal-month-title"></h5>
          <button type="button" class="cal-nav-btn next-month" aria-label="Nasledujúci mesiac">
            <i class="fas fa-chevron-right"></i>
          </button>
        </div>
        <div class="cal-grid">${e}</div>
        <div class="cal-legend">
          <div class="legend-item">
            <span class="legend-color color-available"></span>
            <span>Voľné</span>
          </div>
          <div class="legend-item">
            <span class="legend-color color-busy"></span>
            <span>Málo voľných</span>
          </div>
          <div class="legend-item">
            <span class="legend-color color-full"></span>
            <span>Plné</span>
          </div>
          <div class="legend-item">
            <span class="legend-color color-closed"></span>
            <span>Zatvorené</span>
          </div>
        </div>
      </div>`),
        this.container
          .querySelector(".prev-month")
          .addEventListener("click", (e) => {
            (e.preventDefault(), this.changeMonth(-1));
          }),
        this.container
          .querySelector(".next-month")
          .addEventListener("click", (e) => {
            (e.preventDefault(), this.changeMonth(1));
          }));
    }
    changeMonth(e) {
      let nextM = this.currentMonth + e;
      let nextY = this.currentYear;
      if (nextM > 12) {
        nextM = 1;
        nextY++;
      }
      if (nextM < 1) {
        nextM = 12;
        nextY--;
      }

      if (!this.options.allowAdminSelection) {
        let now = new Date();
        if (
          nextY < now.getFullYear() ||
          (nextY === now.getFullYear() && nextM < now.getMonth() + 1)
        )
          return;

        let maxAdvanceDays = this.options.maxAdvance || 60;
        let maxDate = new Date();
        maxDate.setDate(maxDate.getDate() + maxAdvanceDays);

        let targetMonthFirstDay = new Date(nextY, nextM - 1, 1);
        if (targetMonthFirstDay > maxDate) return;
      }

      this.currentMonth = nextM;
      this.currentYear = nextY;
      this.fetchData();
    }
    async fetchData() {
      this.setLoading(!0);
      let e =
        `${this.options.apiBase}?company_id=${this.options.companyId}&month=${this.currentMonth}&year=` +
        this.currentYear;
      (this.options.service_id &&
        (e += "&service_id=" + this.options.service_id),
        this.options.employee_id &&
          (e += "&employee_id=" + this.options.employee_id));
      try {
        var t = await (
          await fetch(e, { headers: { "X-Requested-With": "XMLHttpRequest" } })
        ).json();
        t.success
          ? ((this.data = t.data && t.data.data ? t.data.data : t.data),
            this.renderDays(),
            this.updateHeader())
          : this.renderError(t.error || "Chyba pri načítaní.");
      } catch (e) {
        this.renderError("Nepodarilo sa pripojiť.");
      } finally {
        this.setLoading(!1);
      }
    }
    renderError(e) {
      var t,
        a = this.elements.grid;
      a &&
        (this.clearGrid(),
        ((t = document.createElement("div")).className =
          "cal-error small text-danger p-3 w-100 text-center"),
        (t.style.gridColumn = "span 7"),
        (t.textContent = e),
        a.appendChild(t));
    }
    clearGrid() {
      let t = this.elements.grid;
      if (t) {
        let e = t.querySelectorAll(".cal-day");
        e.forEach((e) => e.remove());
      }
    }
    setLoading(e) {
      var t = this.elements.grid;
      if (t)
        if (e) {
          this.clearGrid();
          for (let e = 0; e < 35; e++) {
            var a = document.createElement("div");
            ((a.className = "cal-day skeleton"),
              (a.style.cssText = "min-height:54px;"),
              t.appendChild(a));
          }
          t.classList.add("is-loading");
        } else t.classList.remove("is-loading");
    }
    updateHeader() {
      this.elements.title &&
        (this.elements.title.textContent =
          [
            "Január",
            "Február",
            "Marec",
            "Apríl",
            "Máj",
            "Jún",
            "Júl",
            "August",
            "September",
            "Október",
            "November",
            "December",
          ][this.currentMonth - 1] +
          " " +
          this.currentYear);
    }
    renderDays() {
      if (this.elements.grid && this.data) {
        this.clearGrid();
        let n = this.elements.grid;
        var e = new Date(this.currentYear, this.currentMonth - 1, 1).getDay(),
          t = 0 === e ? 6 : e - 1;
        for (let e = 0; e < t; e++) {
          var a = document.createElement("div");
          ((a.className = "cal-day empty"), n.appendChild(a));
        }
        var s = new Date(this.currentYear, this.currentMonth, 0).getDate(),
          i = new Date(),
          l =
            (i.setHours(0, 0, 0, 0),
            `${i.getFullYear()}-${String(i.getMonth() + 1).padStart(2, "0")}-${String(i.getDate()).padStart(2, "0")}`);

        let maxAdvanceDays = this.options.maxAdvance || 60;
        let maxDate = new Date();
        maxDate.setDate(maxDate.getDate() + maxAdvanceDays);
        maxDate.setHours(0, 0, 0, 0);

        for (let a = 1; a <= s; a++) {
          var r = this.data.days[a];
          if (r) {
            let e =
              `${this.currentYear}-${String(this.currentMonth).padStart(2, "0")}-` +
              String(a).padStart(2, "0");
            let currentDateObj = new Date(
              this.currentYear,
              this.currentMonth - 1,
              a,
            );
            var c = currentDateObj < i,
              isBeyondHorizon = currentDateObj > maxDate,
              o = e === l,
              d =
                this.selectedDate === e ||
                (this.selectedDates && this.selectedDates.includes(e)),
              h = r.status,
              p = ["cal-day", h],
              o =
                (o && p.push("today"),
                d && p.push("selected"),
                this.options.allowAdminSelection ||
                  (!c &&
                    !isBeyondHorizon &&
                    !["holiday", "closed", "past"].includes(h)));
            o || p.push("disabled");
            let t = document.createElement("button");
            t.setAttribute("type", "button");

            let statusText = "Dostupné";
            if (h === "full") statusText = "Obsadené";
            if (h === "closed") statusText = "Zatvorené";
            if (h === "holiday") statusText = "Sviatok";
            if (!o) statusText = "Nedostupné";
            t.setAttribute(
              "aria-label",
              `${a}. ${this.currentMonth}. ${this.currentYear} - ${statusText}`,
            );
            t.setAttribute("aria-pressed", d ? "true" : "false");

            t.className = p.join(" ");
            d =
              this.options.allowAdminSelection && 0 < r.count
                ? `<span class="cal-count-badge">${r.count}</span>`
                : "";
            ((t.innerHTML =
              `
        <span class="cal-day-num">${a}</span>
        <span class="cal-day-indicator"></span>
        ` + d),
              o
                ? t.addEventListener("click", () => {
                    ((this.selectedDates && 0 !== this.selectedDates.length) ||
                      n
                        .querySelectorAll(".cal-day.selected")
                        .forEach((e) => e.classList.remove("selected")),
                      t.classList.add("selected"),
                      (this.selectedDate = e),
                      "function" == typeof this.options.onDateSelect &&
                        this.options.onDateSelect(e));
                  })
                : (t.style.cursor = "default"),
              n.appendChild(t));
          }
        }
      }
    }
  }
  if (!document.getElementById("sc-skeleton-style")) {
    let e = document.createElement("style");
    ((e.id = "sc-skeleton-style"),
      (e.textContent = `
    @keyframes calSkeleton {
      0%   { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }
    .cal-day.skeleton {
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 400% 100%;
      animation: calSkeleton 1.5s infinite;
      border: none !important;
    }
    [data-bs-theme="dark"] .cal-day.skeleton {
      background: linear-gradient(90deg, rgba(255,255,255,0.02) 25%, rgba(255,255,255,0.06) 50%, rgba(255,255,255,0.02) 75%);
    }
    .cal-count-badge {
      font-size: .6rem;
      font-weight: 800;
      background: rgba(37,99,235,.12);
      color: #2563eb;
      border-radius: 5px;
      padding: 1px 5px;
      margin-top: 2px;
      line-height: 1.4;
    }
    .cal-day.selected .cal-count-badge {
      background: rgba(255,255,255,.25);
      color: #fff;
    }
    .cal-day.available .cal-day-indicator { background: #10b981; }
    .cal-day.busy     .cal-day-indicator { background: #f59e0b; }
    .cal-day.full     .cal-day-indicator { background: #ef4444; }
    .cal-day.closed   .cal-day-indicator,
    .cal-day.holiday  .cal-day-indicator,
    .cal-day.past     .cal-day-indicator { background: #cbd5e1; }
    .cal-day.today    .cal-day-indicator { border: 1px solid #2563eb; }
    .cal-day.selected .cal-day-indicator { background: rgba(255,255,255,.7) !important; }
    .cal-day.disabled { opacity: .45; cursor: default !important; pointer-events: none; }
    .cal-day.past     { opacity: .35; cursor: default !important; pointer-events: none; }
  `),
      document.head.appendChild(e));
  }
  ((window.SmartCalendar = a),
    (window.LavdinCalendar = { create: (e, t) => new a(e, t) }));
}
