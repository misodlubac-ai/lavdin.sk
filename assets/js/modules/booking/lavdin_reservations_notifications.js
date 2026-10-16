var LavdinReservationsNotifications = {
  lastCount: -1,
  isFirstRun: !0,
  container: null,
  pollTimer: null,
  pollInterval: 45e3,
  failures: 0,
  init() {
    var t;
    if (!window.IS_LOGGED_IN) return;
    t = window.USER_ROLE || "guest";
    if (
      !["company_admin", "superadmin", "employee", "admin", "vendor"].includes(
        t,
      )
    )
      return;

    this.createContainer();
    this.poll();
    this.startPolling();
    document.addEventListener("visibilitychange", () => {
      "visible" === document.visibilityState
        ? this.resumePolling()
        : this.pausePolling();
    });
  },
  createContainer() {
    document.getElementById("lavdin-toast-container")
      ? (this.container = document.getElementById("lavdin-toast-container"))
      : ((this.container = document.createElement("div")),
        (this.container.id = "lavdin-toast-container"),
        document.body.appendChild(this.container));
  },
  startPolling() {
    (this.pollTimer && clearInterval(this.pollTimer),
      (this.pollTimer = setInterval(() => this.poll(), this.pollInterval)));
  },
  pausePolling() {
    this.pollTimer && (clearInterval(this.pollTimer), (this.pollTimer = null));
  },
  resumePolling() {
    ((this.pollInterval = 45e3),
      (this.failures = 0),
      this.poll(),
      this.startPolling());
  },
  async poll() {
    if (!window.IS_LOGGED_IN) {
      this.pausePolling();
      return;
    }

    let role = window.USER_ROLE || "user";
    if (
      !["company_admin", "superadmin", "employee", "admin", "vendor"].includes(
        role,
      )
    ) {
      this.pausePolling();
      return;
    }

    try {
      var i = await fetch("/api/reservation/total");
      if (!i.ok) throw new Error("Network response was not ok");
      var t,
        e,
        s,
        n,
        o = await i.json();
      ((this.failures = 0),
        o.success &&
          ((t = parseInt(o.data?.count ?? o.count, 10)),
          this.updateBadges(t),
          !this.isFirstRun &&
            t > this.lastCount &&
            -1 !== this.lastCount &&
            (window.location.pathname.includes("reservations") ||
              ((e = t - this.lastCount),
              (s = "Nová rezervácia"),
              (n =
                1 == e
                  ? "Máte novú nespracovanú rezerváciu."
                  : `Máte ${e} nových nespracovaných rezervácií.`),
              "hidden" === document.visibilityState &&
                "Notification" in window &&
                "granted" === Notification.permission &&
                this.showBrowserNotification(s, n),
              this.showToast(s, n))),
          (this.lastCount = t),
          (this.isFirstRun = !1)),
        45e3 < this.pollInterval &&
          ((this.pollInterval = 45e3), this.startPolling()));
    } catch (t) {
      this.failures++;
      i = Math.min(45e3 * Math.pow(2, this.failures), 3e5);
      this.pollInterval !== i && ((this.pollInterval = i), this.startPolling());
    }
  },
  updateBadges(i) {
    document.querySelectorAll(".res-unread-count-badge").forEach((t) => {
      t.textContent = 99 < i ? "99+" : i;
      t.style.setProperty(
        "display",
        0 < i ? "inline-block" : "none",
        "important",
      );
    });
    if (typeof window.updateGlobalNotifications === "function")
      window.updateGlobalNotifications();
  },
  showBrowserNotification(i, e) {
    try {
      let t = new Notification(i, {
        body: e,
        icon: "/favicon.png",
        badge: "/favicon.png",
        tag: "lavdin-reservation-" + Date.now(),
        requireInteraction: !1,
      });
      ((t.onclick = () => {
        (window.focus(),
          (window.location.href = "/admin/index?page=reservations"),
          t.close());
      }),
        setTimeout(() => t.close(), 8e3));
    } catch (t) {
      console.warn("[Reservations] Browser notification failed:", t.message);
    }
  },
  showToast(t, s) {
    if (this.container) {
      let i = document.createElement("div"),
        e =
          ((i.className = "lavdin-toast reservation-toast"),
          (i.innerHTML = `
            <i class="fas fa-calendar-check"></i>
            <div class="lavdin-toast-content">
                <div class="lavdin-toast-title">${t}</div>
                <div class="lavdin-toast-msg">${s}</div>
            </div>
            <div class="lavdin-toast-close"><i class="fas fa-times fa-xs"></i></div>
        `),
          this.container.appendChild(i),
          setTimeout(() => i.classList.add("show"), 100),
          setTimeout(() => this.closeToast(i), 6e3));
      ((i.querySelector(".lavdin-toast-close").onclick = (t) => {
        (t.stopPropagation(), clearTimeout(e), this.closeToast(i));
      }),
        (i.onclick = () => {
          window.location.href = "/admin/index?page=reservations";
        }));
    }
  },
  closeToast(t) {
    (t.classList.remove("show"), setTimeout(() => t.remove(), 400));
  },
};
(document.addEventListener("DOMContentLoaded", () => {
  LavdinReservationsNotifications.init();
}),
  window.addEventListener("lavdin:pageLoaded", () => {
    window.IS_LOGGED_IN && LavdinReservationsNotifications.poll();
  }));
