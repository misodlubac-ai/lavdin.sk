var LavdinNotifications = {
  lastCount: -1,
  isFirstRun: !0,
  container: null,
  pollTimer: null,
  pollInterval: 1e4,
  failures: 0,
  notifPermission: "default",
  init() {
    window.IS_LOGGED_IN &&
      (this.createContainer(),
        this.requestNotificationPermission(),
        this.fetchBaseline(),
        "complete" === document.readyState
          ? (this.initPusher(), "Notification" in window && Notification.permission === "granted" && this.subscribeToPushNotifications())
          : window.addEventListener("load", () => {
              this.initPusher();
              "Notification" in window && Notification.permission === "granted" && this.subscribeToPushNotifications();
            }));
  },
  createContainer() {
    document.getElementById("lavdin-toast-container")
      ? (this.container = document.getElementById("lavdin-toast-container"))
      : ((this.container = document.createElement("div")),
        (this.container.id = "lavdin-toast-container"),
        document.body.appendChild(this.container));
  },
  // UPDATE 2 [CODE-NOTIFY-XSS-001]: only same-origin HTTP(S) notification links may be navigated.
  safeNotificationHref(value) {
    const raw = String(value ?? '').trim();
    if (!raw) return '#';
    try {
      const url = new URL(raw, window.location.origin);
      if ((url.protocol === 'http:' || url.protocol === 'https:') && url.origin === window.location.origin) {
        return url.href;
      }
    } catch (_) {}
    return '#';
  },
  requestNotificationPermission() {
    if ("Notification" in window) {
      this.notifPermission = Notification.permission;
      if ("default" === this.notifPermission) {
        let t = () => {
          Notification.requestPermission().then((perm) => {
            this.notifPermission = perm;
            if (perm === "granted") {
              this.subscribeToPushNotifications();
            }
          });
          document.removeEventListener("click", t);
          document.removeEventListener("keydown", t);
        };
        document.addEventListener("click", t, { once: !0 });
        document.addEventListener("keydown", t, { once: !0 });
      }
    } else {
      this.notifPermission = "unsupported";
    }
  },
  async fetchBaseline() {
    try {
      var t,
        i,
        e = await fetch("/api/messages/summary", {
          headers: {
            "X-Requested-With": "XMLHttpRequest",
            Accept: "application/json",
          },
        });
      e.ok &&
        (t = await e.json()).success &&
        ((i = parseInt(t.data?.unread_count ?? t.unread_count ?? 0, 10)),
          (this.lastCount = i),
          this.updateBadges(i));

      if (window.USER_ROLE === 'superadmin' || window.USER_ROLE === 'company_admin') {
        fetch('/api/support/fetch?mode=summary').then(r => r.json()).then(data => {
          if (data.status === 'success') {
            document.querySelectorAll('.support-unread-badge').forEach(el => {
              if (data.unread_count > 0) {
                el.style.display = 'inline-block';
                el.textContent = data.unread_count;
              } else {
                el.style.display = 'none';
              }
            });
          }
        }).catch(e => { });
      }
    } catch (t) {
      if (t.name !== 'AbortError') {
        console.warn(
          "[Notifications] Failed to fetch baseline unread count:",
          t.message || t,
        );
      }
    }

    // Fetch General Notifications History
    this.fetchNotificationsHistory();
  },

  async fetchNotificationsHistory() {
    try {
      const res = await fetch('/api/notifications/fetch', {
        headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" }
      });
      const data = await res.json();
      if (data.status === 'success') {
        const lists = document.querySelectorAll('.dynamic-notifications-list');
        lists.forEach(list => {
          list.innerHTML = '';
          if (data.data.length === 0) {
            list.innerHTML = '<li><span class="dropdown-item text-muted small text-center">Žiadne upozornenia</span></li>';
          } else {
            data.data.forEach(n => {
              const li = document.createElement('li');
              // UPDATE 2 [CODE-NOTIFY-XSS-001]: build notification content with DOM/textContent; title/message/link may contain user-derived data.
              const row = document.createElement('div');
              row.className = 'dropdown-item d-flex align-items-start justify-content-between';
              if (parseInt(n.is_read, 10) === 0) {
                row.style.fontWeight = 'bold';
              }

              const linkEl = document.createElement('a');
              linkEl.href = this.safeNotificationHref(n.link);
              linkEl.className = 'text-decoration-none text-dark flex-grow-1 d-flex flex-column';
              linkEl.style.whiteSpace = 'normal';
              linkEl.dataset.id = String(n.id ?? '');

              const titleEl = document.createElement('span');
              titleEl.className = 'small';
              titleEl.textContent = String(n.title ?? '');
              const messageEl = document.createElement('span');
              messageEl.className = 'text-muted';
              messageEl.style.fontSize = '11px';
              messageEl.textContent = String(n.message ?? '');
              linkEl.append(titleEl, messageEl);

              const delBtn = document.createElement('button');
              delBtn.type = 'button';
              delBtn.className = 'btn btn-sm text-danger ms-2 p-0 border-0 delete-notification-btn';
              delBtn.dataset.id = String(n.id ?? '');
              delBtn.title = 'Vymazať';
              delBtn.style.background = 'transparent';
              const delIcon = document.createElement('i');
              delIcon.className = 'fas fa-times';
              delBtn.appendChild(delIcon);

              row.append(linkEl, delBtn);
              li.appendChild(row);
              if (linkEl) {
                linkEl.addEventListener('click', () => {
                  if (parseInt(n.is_read) === 0) {
                    fetch('/api/notifications/read', {
                      method: 'POST',
                      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': (document.querySelector('meta[name="csrf-token"]')?.content || '') || '' },
                      body: JSON.stringify({ id: n.id })
                    });
                  }
                });
              }

              // UPDATE 2 [CODE-NOTIFY-XSS-001]: delBtn was created above as a DOM node, so the old innerHTML/querySelector lookup was intentionally removed.
              if (delBtn) {
                delBtn.addEventListener('click', (e) => {
                  e.preventDefault();
                  e.stopPropagation();
                  li.style.opacity = '0.5';
                  fetch('/api/notifications/delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': (document.querySelector('meta[name="csrf-token"]')?.content || '') || '' },
                    body: JSON.stringify({ id: n.id })
                  }).then(() => {
                    li.remove();
                    if (list.querySelectorAll('li').length === 0) {
                        list.innerHTML = '<li><span class="dropdown-item text-muted small text-center">Žiadne upozornenia</span></li>';
                    }
                  });
                });
              }
              
              list.appendChild(li);
            });
          }
        });

        // UPDATE 2 [NOTIF-SYNC-001]: apply the authoritative history count in both directions, including zero.
        const notificationUnreadCount = parseInt(data.unread_count ?? 0, 10) || 0;
        window.lavdinHistoryUnreadCount = notificationUnreadCount;
        if (typeof window.updateGlobalNotifications === 'function') {
          window._lavdinForceUpdateGlobalNotifications = true;
          window.updateGlobalNotifications();
        } else {
          document.querySelectorAll(".global-notifications-badge").forEach((t) => {
            t.style.display = notificationUnreadCount > 0 ? "inline-block" : "none";
          });
        }

        const markAllBtns = document.querySelectorAll('.markAllNotificationsRead');
        markAllBtns.forEach(markAll => {
          if (!markAll.dataset.bound) {
            markAll.dataset.bound = "1";
            markAll.addEventListener('click', (e) => {
              e.preventDefault();
              e.stopPropagation();
              
              markAllBtns.forEach(btn => btn.innerText = 'Vymazávam...');
              
              fetch('/api/notifications/delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': (document.querySelector('meta[name="csrf-token"]')?.content || '') || '' },
                body: JSON.stringify({ id: 0 })
              }).then((res) => {
                if (res.ok) {
                  window.lavdinHistoryUnreadCount = 0;
                  if (typeof window.updateGlobalNotifications === 'function') {
                    window._lavdinForceUpdateGlobalNotifications = true;
                    window.updateGlobalNotifications();
                  } else {
                    document.querySelectorAll(".global-notifications-badge").forEach((t) => {
                      t.style.display = "none";
                    });
                  }
                  markAllBtns.forEach(btn => btn.innerText = 'Vymazať všetko');
                  this.fetchNotificationsHistory();
                }
              });
            });
          }
        });
      }
    } catch (e) {
      console.warn('Failed to fetch notifications history', e);
    }
  },
  initPusher() {
    if (!window.LAVDIN_PUSHER) {
      console.warn("[Notifications] LAVDIN_PUSHER config not found - Pusher disabled");
      return;
    }
    if (!window.Pusher) {
      console.warn("[Notifications] Pusher JS library not loaded - retrying in 2s");
      setTimeout(() => this.initPusher(), 2000);
      return;
    }

    Pusher.logToConsole = false;

    if (!window.lavdinGlobalPusher) {
      window.lavdinGlobalPusher = new Pusher(window.LAVDIN_PUSHER.key, {
        cluster: window.LAVDIN_PUSHER.cluster,
        forceTLS: true
      });
      window.lavdinGlobalPusher.connection.bind('state_change', function (states) {
        if (states.current === 'connected') {
          console.info("[Notifications] Pusher connected");
        }
      });
      window.lavdinGlobalPusher.connection.bind('error', function (err) {
        if (err && err.error && err.error.data) {
          console.warn("[Notifications] Pusher issue (code " + err.error.data.code + "):", err.error.data.message);
        } else if (err && err.type === "PusherError" && err.data) {
          console.warn("[Notifications] Pusher issue (code " + err.data.code + "):", err.data.message);
        }
      });

      window.addEventListener('beforeunload', () => {
        try {
          if (window.lavdinGlobalPusher) {
            window.lavdinGlobalPusher.disconnect();
          }
        } catch (_) {}
      });
    }

    // Subscribe to user's personal chat channel
    console.info("[Notifications] Subscribing to channel:", window.LAVDIN_PUSHER.channel);
    window.lavdinGlobalPusher
      .subscribe(window.LAVDIN_PUSHER.channel)
      .bind("new_message", (data) => {
        if (window._chatReborn) {
          window._chatReborn.loadContacts(true);
          window._chatReborn.loadMessages(true);
        }
        if (!data.is_sent) {
          var newCount = (-1 === this.lastCount ? 0 : this.lastCount) + 1;
          this.lastCount = newCount;
          this.updateBadges(newCount);

          var isOnChatPage =
            window.location.pathname.includes("/chat") ||
            window.location.pathname.includes("mailbox");

          if ("hidden" === document.visibilityState) {
            this.showBrowserNotification("Nová správa", "Máte novú neprečítanú správu v chate.", "/app/client/chat");
          } else if (!isOnChatPage) {
            this.showToast("Nová správa", "Máte novú neprečítanú správu v chate.");
          }
        }
      });

    // Subscribe to general notifications channel
    if (window.LAVDIN_PUSHER.notificationsChannel) {
      window.lavdinGlobalPusher
        .subscribe(window.LAVDIN_PUSHER.notificationsChannel)
        .bind("new_notification", (data) => {
          if (data && data.title) {
            var msg = data.message || "";
            if ("hidden" === document.visibilityState) {
              this.showBrowserNotification(data.title, msg, data.link);
            } else {
              this.showToast(data.title, msg);
            }
            // Update global dot if it exists
            window.lavdinHistoryUnreadCount = (window.lavdinHistoryUnreadCount || 0) + 1;
            if (typeof window.updateGlobalNotifications === 'function') {
              window._lavdinForceUpdateGlobalNotifications = true;
              window.updateGlobalNotifications();
            } else {
              document.querySelectorAll(".global-notifications-badge").forEach((t) => {
                t.style.display = "inline-block";
              });
            }
            // Update reservations badge if applicable
            if (data.type && data.type.includes('reservation')) {
              document.querySelectorAll(".res-unread-count-badge").forEach((t) => {
                var c = parseInt(t.textContent) || 0;
                t.textContent = c + 1;
                t.style.display = "inline-block";
              });
            }
          }
        });
    }

    // Subscribe to support channel for superadmin
    if (window.USER_ROLE === 'superadmin') {
      window.lavdinGlobalPusher.subscribe('support-admin').bind('new_support_message', (t) => {
        if (window.location.pathname.includes("support_inbox")) return;
        var title = "Podpora (Live Chat)",
          msg = "Nová správa od návštevníka.";
        if ("hidden" === document.visibilityState) {
          this.showBrowserNotification(title, msg, "/superadmin/support_inbox");
        } else {
          this.showToast(title, msg);
        }
        document.querySelectorAll('.support-unread-badge').forEach(el => {
          var c = parseInt(el.textContent) || 0;
          el.style.display = 'inline-block';
          el.textContent = c + 1;
        });
      });
    }

    // Global helper to reset unread count
    window.lavdinResetUnreadCount = (t = 0) => {
      this.lastCount = t;
      this.updateBadges(t);
    };
  },
  updateBadges(i) {
    document.querySelectorAll(".unread-count-badge").forEach((t) => {
      ((t.textContent = 99 < i ? "99+" : i),
        (t.style.display = 0 < i ? "flex" : "none"));
    });
    var t = document.title.replace(/^\(\d+\+?\)\s*/, "");
    ((document.title = 0 < i ? `(${99 < i ? "99+" : i}) ` + t : t),
      this.updateFaviconBadge(i));
    if (typeof window.updateGlobalNotifications === 'function') window.updateGlobalNotifications();
  },
  updateFaviconBadge(n) {
    let o = document.querySelector("link[data-default-icon]");
    if (o)
      if (0 === n) o.href = o.getAttribute("data-default-icon");
      else {
        let t = document.createElement("canvas"),
          i = ((t.width = 32), (t.height = 32), t.getContext("2d")),
          e = new Image();
        ((e.crossOrigin = "anonymous"),
          (e.onload = () => {
            (i.drawImage(e, 0, 0, 32, 32),
              (i.fillStyle = "#ef4444"),
              i.beginPath(),
              i.arc(24, 8, 8, 0, 2 * Math.PI),
              i.fill(),
              (i.fillStyle = "#fff"),
              (i.font = "bold 11px sans-serif"),
              (i.textAlign = "center"),
              (i.textBaseline = "middle"),
              i.fillText(9 < n ? "9+" : String(n), 24, 8),
              (o.href = t.toDataURL("image/png")));
          }),
          (e.src = o.getAttribute("data-default-icon")));
      }
  },
  showBrowserNotification(i, e, n) {
    if ("granted" === this.notifPermission && "Notification" in window) {
      this.legacyNotification(i, e, n);
    } else {
      console.warn("[Notifications] Permission not granted or Notification API unsupported.");
    }
  },
  legacyNotification(i, e, n) {
    try {
      let t = new Notification(i, {
        body: e,
        icon: window.location.origin + "/favicon.png",
        badge: window.location.origin + "/favicon.png",
        tag: "lavdin-chat",
        silent: !1,
      });
      ((t.onclick = () => {
        (window.focus(), n && (window.location.href = n), t.close());
      }),
        setTimeout(() => t.close(), 8e3));
    } catch (t) {
      console.warn("[Notifications] Legacy notification failed:", t.message);
    }
  },
  showToast(t, n) {
    if (this.container) {
      // UPDATE 2 [CODE-NOTIFY-XSS-001]: title/message may contain user-derived values; render as text, never HTML.
      const toast = document.createElement("div");
      toast.className = "lavdin-toast";

      const chatIcon = document.createElement("i");
      chatIcon.className = "fas fa-comment-dots";
      const content = document.createElement("div");
      content.className = "lavdin-toast-content";
      const title = document.createElement("div");
      title.className = "lavdin-toast-title";
      title.textContent = String(t ?? "");
      const message = document.createElement("div");
      message.className = "lavdin-toast-msg";
      message.textContent = String(n ?? "");
      content.append(title, message);

      const close = document.createElement("div");
      close.className = "lavdin-toast-close";
      const closeIcon = document.createElement("i");
      closeIcon.className = "fas fa-times fa-xs";
      close.appendChild(closeIcon);
      toast.append(chatIcon, content, close);
      this.container.appendChild(toast);

      setTimeout(() => toast.classList.add("show"), 100);
      const timer = setTimeout(() => this.closeToast(toast), 5e3);
      close.onclick = (event) => {
        event.stopPropagation();
        clearTimeout(timer);
        this.closeToast(toast);
      };
      toast.onclick = (event) => {
        if (!event.target.closest(".lavdin-toast-close")) {
          window.location.href = "/chat";
        }
      };
    }
  },
  closeToast(t) {
    (t.classList.remove("show"), setTimeout(() => t.remove(), 400));
  },
  async subscribeToPushNotifications() {
    if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
      return;
    }

    if (Notification.permission === 'denied') {
      // User has explicitly blocked notifications; avoid attempting subscription
      return;
    }

    const instanceId = window.LAVDIN_PUSHER?.beamsInstanceId;
    if (!instanceId) return;

    // Make sure the Beams SDK is loaded
    if (typeof PusherPushNotifications === 'undefined') {
      console.warn('[Pusher Beams] SDK not loaded yet.');
      return;
    }

    try {
      const registration = await navigator.serviceWorker.register('/sw.js');
      const beamsClient = new PusherPushNotifications.Client({
        instanceId: instanceId,
        serviceWorkerRegistration: registration,
      });

      await beamsClient.start();
      console.log('[Pusher Beams] Client started');

      // Determine interest based on role/company
      const isCompanyAdmin = ['company_admin', 'employee', 'admin'].includes(window.USER_ROLE);
      await beamsClient.addDeviceInterest('hello');

      if (window.USER_ROLE === 'superadmin') {
        await beamsClient.addDeviceInterest('superadmin');
      }

      console.log('[Pusher Beams] Successfully registered and subscribed!');
    } catch (err) {
      if (err.name === 'NotAllowedError' || (err instanceof DOMException && err.name === 'NotAllowedError')) {
        console.warn('[Pusher Beams] Notification permission was denied or dismissed by the user.');
      } else if (err instanceof DOMException && err.message.includes('insecure')) {
        console.warn('[Pusher Beams] Notifications disabled (likely Private Browsing or strict privacy settings).');
      } else {
        console.error('[Pusher Beams] Subscription failed:', err);
      }
    }
  },
};

document.addEventListener("DOMContentLoaded", () => {
  LavdinNotifications.init();
});

window.addEventListener("lavdin:pageLoaded", () => {
  window.IS_LOGGED_IN && LavdinNotifications.fetchBaseline();
});
/*
LAVDIN UPDATE 1+2 — ARCHÍV PÔVODNÉHO KÓDU (NEAKTÍVNY)
Zdroj: pôvodný Archive.zip.
Účel: zachovať presný odstránený/nahradený kód spolu s dôvodom zmeny pre ručné rozhodnutie programátora.
Aktívny kód sa nachádza vyššie v súbore; tento archív je NEAKTÍVNY a nesmie sa automaticky obnovovať.
Pri návrate starého kódu treba najprv odstrániť alebo zosúladiť aktuálnu náhradu, aby nevznikla duplicitná logika.

--- OLD-CODE HUNK 001 | REPLACED | Archive.zip lines 104-114 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [CODE-NOTIFY-XSS-001]: build notification content with DOM/textContent; title/message/link may contain user-derived data.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 124-124.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
              li.innerHTML = `<div class="dropdown-item d-flex align-items-start justify-content-between" style="${parseInt(n.is_read) === 0 ? 'background-color:#f8f9fa;font-weight:bold;' : ''}">
                              <a href="${n.link || '#'}" class="text-decoration-none text-dark flex-grow-1 d-flex flex-column" style="white-space: normal;" data-id="${n.id}">
                                <span class="small">${n.title}</span>
                                <span class="text-muted" style="font-size:11px;">${n.message}</span>
                              </a>
                              <button class="btn btn-sm text-danger ms-2 p-0 border-0 delete-notification-btn" data-id="${n.id}" title="Vymazať" style="background:transparent;">
                                <i class="fas fa-times"></i>
                              </button>
                            </div>`;
                            
              const linkEl = li.querySelector('a');
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 002 | REPLACED | Archive.zip lines 127-127 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [CODE-NOTIFY-XSS-001]: build notification content with DOM/textContent; title/message/link may contain user-derived data.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 108-108.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
              const delBtn = li.querySelector('.delete-notification-btn');
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 003 | REPLACED | Archive.zip lines 151-155 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [CODE-NOTIFY-XSS-001]: delete button sa vytvára ako DOM node a používa sa priamo; staré innerHTML/querySelector skladanie bolo odstránené spolu s nebezpečným DOM sinkom.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 254-254.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
        if (data.unread_count > 0) {
          document.querySelectorAll(".global-notifications-badge").forEach((t) => {
            t.style.display = "inline-block";
          });
        }
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 004 | REPLACED | Archive.zip lines 363-383 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [CODE-NOTIFY-XSS-001]: title/message may contain user-derived values; render as text, never HTML.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 391-391.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
      let i = document.createElement("div"),
        e =
          ((i.className = "lavdin-toast"),
            (i.innerHTML = `
            <i class="fas fa-comment-dots"></i>
            <div class="lavdin-toast-content">
                <div class="lavdin-toast-title">${t}</div>
                <div class="lavdin-toast-msg">${n}</div>
            </div>
            <div class="lavdin-toast-close"><i class="fas fa-times fa-xs"></i></div>
        `),
            this.container.appendChild(i),
            setTimeout(() => i.classList.add("show"), 100),
            setTimeout(() => this.closeToast(i), 5e3));
      ((i.querySelector(".lavdin-toast-close").onclick = (t) => {
        (t.stopPropagation(), clearTimeout(e), this.closeToast(i));
      }),
        (i.onclick = (t) => {
          t.target.closest(".lavdin-toast-close") ||
            (window.location.href = "/chat");
        }));
----- END ORIGINAL CODE -----

*/
