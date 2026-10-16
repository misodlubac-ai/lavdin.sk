(() => {
  function e() {
    let o = document.getElementById("forum-search-input"),
      n = document.getElementById("forum-search-results");
    if (o && n) {
      o.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
          e.preventDefault();
          let q = o.value.trim();
          if (q.length > 0) {
            if (window.loadPage) {
              window.loadPage("/forum?q=" + encodeURIComponent(q));
            } else {
              window.location.href = "/forum?q=" + encodeURIComponent(q);
            }
          }
        }
      });
      let e;
      (o.addEventListener("input", () => {
        clearTimeout(e);
        let i = o.value.trim();
        i.length < 3
          ? n.classList.remove("active")
          : (e = setTimeout(async () => {
              try {
                var e,
                  t,
                  a,
                  r = await (
                    await fetch("/api/forum/search?q=" + encodeURIComponent(i))
                  ).json();
                r.success &&
                  ((e = r.results),
                  (t = o),
                  (a = n),
                  0 === e.length
                    ? (a.innerHTML =
                        '<div class="search-no-results">Nenašli sa žiadne výsledky.</div>')
                    : ((a.innerHTML = e
                        .map(
                          (e) => `
                <a href="/topic?id=${e.id}" class="search-result-item">
                    <div class="fr-avatar" style="background:${e.avatar_bg}">${e.initial}</div>
                    <div class="search-result-info">
                        <span class="search-result-title">${e.title}</span>
                        <div class="search-result-meta">
                            <span><i class="far fa-folder me-1"></i>${e.category_name}</span> • 
                            <span>${e.replies} odpovedí</span>
                        </div>
                    </div>
                </a>
            `,
                        )
                        .join("")),
                      (a.innerHTML += `<a href="/search?q=${encodeURIComponent(t.value)}" class="search-result-item justify-content-center fw-bold" style="background:var(--fr-surface); color:var(--fr-primary);">Zobraziť všetky výsledky</a>`)),
                  a.classList.add("active"));
              } catch (e) {
                console.error("[Forum] Search error:", e);
              }
            }, 300));
      }),
        document.addEventListener("click", (e) => {
          o.contains(e.target) ||
            n.contains(e.target) ||
            n.classList.remove("active");
        }));
    }
  }
  function r() {
    let m = document.getElementById("reply-form-el"),
      p = document.getElementById("posts-container");
    var e = document.querySelector("[data-topic-id]");
    if (m) {
      let l = e ? e.getAttribute("data-topic-id") : 0;
      m.addEventListener("submit", async (e) => {
        e.preventDefault();
        if (m.dataset.submitting) return;
        m.dataset.submitting = "true";
        var t,
          e = new FormData(m),
          a =
            (e.append("topic_id", l), m.querySelector('button[type="submit"]')),
          r = a.innerHTML;
        ((a.disabled = !0),
          (a.innerHTML =
            '<i class="fas fa-spinner fa-spin me-2"></i> Odosielam...'));
        try {
          var i,
            o,
            n,
            s,
            d,
            c = await (
              await fetch("/api/forum/post", {
                method: "POST",
                body: e,
              })
            ).json();
          (c.community_acceptance_required || c.data?.community_acceptance_required) ? window.promptCommunityRules(() => { m.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); }) : c.success
            ? ((i = c.post),
              (o = `
        <div class="d-flex gap-0 mb-4 animate-fade-up" id="post-${(t = i).id}" style="animation-play-state: running;">
            <!-- Sidebar -->
            <div class="d-none d-md-flex flex-column align-items-center text-center p-4 rounded-start-3"
                style="width:160px;flex-shrink:0;background:var(--fr-surface);border:1px solid var(--fr-border);border-right:none;">
                ${
                  t.avatar_url
                    ? `
                    <img src="${f(t.avatar_url)}" class="rounded-2 mb-3"
                        style="width:66px;height:66px;object-fit:cover;box-shadow:0 4px 16px rgba(0,0,0,0.4);"
                        alt="Avatar">
                `
                    : `
                    <div class="rounded-2 mb-3 d-flex align-items-center justify-content-center fw-800 "
                        style="width:66px;height:66px;background:var(--fr-primary);font-size:1.4rem;box-shadow:0 4px 16px rgba(0,0,0,0.3);">
                        ${f(t.initial)}
                    </div>
                `
                }
                <div class="fw-800 text-truncate mb-2"
                    style="max-width:130px;font-size:0.85rem;color:var(--fr-text);">
                    ${
                      t.user_id
                        ? `
                        <a href="/profile?id=${t.user_id}"
                            class="text-decoration-none hover-primary transition-base" style="color:var(--fr-text);">
                            ${f(t.display_name)}
                        </a>
                    `
                        : `
                        <span>${f(t.display_name)}</span>
                    `
                    }
                </div>
                ${
                  "company_admin" === t.role || "superadmin" === t.role
                    ? `
                    <span class="fr-author-badge"
                        style="background:rgba(37,99,235,0.1);color:var(--fr-primary);">Admin</span>
                `
                    : ""
                }
            </div>
            <!-- Post body -->
            <div class="flex-grow-1 p-4 rounded-end-3 d-md-block"
                style="background:var(--fr-card);border:1px solid var(--fr-border);min-width:0;">
                <!-- Mobile author row -->
                <div class="d-flex d-md-none align-items-center gap-3 mb-3 pb-3"
                    style="border-bottom:1px solid var(--fr-border);">
                    ${
                      t.avatar_url
                        ? `
                        <img src="${f(t.avatar_url)}" class="rounded-2"
                            style="width:38px;height:38px;object-fit:cover;" alt="">
                    `
                        : `
                        <div class="rounded-2 d-flex align-items-center justify-content-center fw-800 "
                            style="width:38px;height:38px;flex-shrink:0;background:var(--fr-primary);font-size:0.9rem;">
                            ${f(t.initial)}
                        </div>
                    `
                    }
                    <span class="fw-800"
                        style="color:var(--fr-text);font-size:0.9rem;">${f(t.display_name)}</span>
                </div>
                <!-- Header row -->
                <div class="d-flex justify-content-between align-items-center mb-3 pb-3"
                    style="border-bottom:1px solid var(--fr-border);">
                    <span style="font-size:0.8rem;color:var(--fr-text-muted);font-weight:600;">
                        <i class="far fa-clock me-1 opacity-50"></i>${f(t.created_at)}
                    </span>
                    <span style="font-size:0.8rem;font-weight:800;color:var(--fr-text-dim);">NOVO</span>
                </div>
                <!-- Content -->
                <div style="line-height:1.85;font-size:0.98rem;color:var(--fr-text);">
                    ${f(t.content).replace(/\n/g, "<br>")}
                </div>
            </div>
        </div>`),
              (n = document.getElementById("reply-form")),
              p &&
                n &&
                (((s = document.createElement("div")).innerHTML = o),
                (d = s.firstElementChild),
                p.insertBefore(d, n),
                d.scrollIntoView({ behavior: "smooth", block: "center" })),
              (m.querySelector('textarea[name="content"]').value = ""),
              window.LavdinNotifications &&
                "function" == typeof window.LavdinNotifications.showToast &&
                window.LavdinNotifications.showToast(
                  "Úspech",
                  "Vaša odpoveď bola pridaná.",
                ))
            : window.LavdinNotifications &&
                typeof window.LavdinNotifications.showToast === "function"
              ? window.LavdinNotifications.showToast(
                  "Chyba",
                  c.error || "Neznáma chyba",
                )
              : console.error("[Forum] Reply error:", c.error || c.message);
        } catch (e) {
          (console.error("[Forum] AJAX Reply Error:", e),
            window.LavdinNotifications &&
            typeof window.LavdinNotifications.showToast === "function"
              ? window.LavdinNotifications.showToast(
                  "Chyba",
                  "Chyba pri odosielaní. Skontrolujte pripojenie.",
                )
              : console.error("[Forum] Connection error"));
        } finally {
          delete m.dataset.submitting;
          ((a.disabled = !1), (a.innerHTML = r));
        }
      });
    }
  }
  function f(e) {
    var t;
    return e
      ? (((t = document.createElement("div")).textContent = String(e)),
        t.innerHTML)
      : "";
  }
  function t() {
    e();
    {
      let e = document.getElementById("quick-topic-form");
      var t = document.getElementById("trigger-quick-topic"),
        a = document.querySelectorAll(".close-quick-topic");
      (t &&
        t.addEventListener("click", () => {
          "function" == typeof window.openModal &&
            window.openModal("quick-topic-modal");
        }),
        a.forEach((e) => {
          e.addEventListener("click", () => {
            "function" == typeof window.closeModal &&
              window.closeModal("quick-topic-modal");
          });
        }),
        e &&
          e.addEventListener("submit", async (t) => {
            t.preventDefault();
            if (e.dataset.submitting) return;
            e.dataset.submitting = "true";
            t = document.getElementById("quick-topic-submit");
            if (t) {
              var a = t.innerHTML,
                r =
                  ((t.disabled = !0),
                  (t.innerHTML =
                    '<i class="fas fa-spinner fa-spin me-2"></i> Odosielam...'),
                  new FormData(e));
              try {
                let resp = await (
                  await fetch("/api/forum/topic", {
                    method: "POST",
                    body: r,
                  })
                ).json();
                (resp.community_acceptance_required || resp.data?.community_acceptance_required) ? window.promptCommunityRules(() => { e.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); }) : resp.success
                  ? ("function" == typeof window.closeModal &&
                      window.closeModal("quick-topic-modal"),
                    window.LavdinNotifications &&
                      window.LavdinNotifications.showToast(
                        "Úspech",
                        "Téma bola vytvorená.",
                      ),
                    setTimeout(() => {
                      window.location.href = resp.data?.redirect || ("/topic?id=" + (resp.data ? resp.data.topic_id : ""));
                    }, 800))
                  : (window.LavdinNotifications &&
                    typeof window.LavdinNotifications.showToast === "function"
                      ? window.LavdinNotifications.showToast(
                          "Chyba",
                          (resp.message || resp.error) || "Neznáma chyba",
                        )
                      : console.error("[Forum] Topic error:", (resp?.message || resp?.error)),
                    (t.disabled = !1),
                    (t.innerHTML = a));
              } catch (e) {
                (console.error("[Forum] Create topic error:", e),
                  (t.disabled = !1),
                  (t.innerHTML = a));
              } finally {
                delete document.getElementById("quick-topic-form")?.dataset
                  ?.submitting;
              }
            }
          }));
    }
    {
      let e = document.getElementById("create-topic-form");
      e &&
        e.addEventListener("submit", async (t) => {
          t.preventDefault();
          if (e.dataset.submitting) return;
          e.dataset.submitting = "true";
          t = document.getElementById("submit-btn");
          if (t) {
            var a = t.innerHTML,
              r =
                ((t.disabled = !0),
                (t.innerHTML =
                  '<i class="fas fa-spinner fa-spin me-2"></i> Odosielam...'),
                new FormData(e));
            try {
              let resp = await (
                await fetch("/api/forum/topic", {
                  method: "POST",
                  body: r,
                })
              ).json();
              (resp.community_acceptance_required || resp.data?.community_acceptance_required) ? window.promptCommunityRules(() => { e.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); }) : resp.success
                ? (window.LavdinNotifications &&
                    window.LavdinNotifications.showToast(
                      "Úspech",
                      "Téma bola úspešne vytvorená. Presmerúvam...",
                    ),
                  setTimeout(() => {
                    window.location.href = resp.data?.redirect || ("/topic?id=" + (resp.data ? resp.data.topic_id : ""));
                  }, 1200))
                : (window.LavdinNotifications &&
                  typeof window.LavdinNotifications.showToast === "function"
                    ? window.LavdinNotifications.showToast(
                        "Chyba",
                        (resp.message || resp.error) || "Neznáma chyba",
                      )
                    : console.error("[Forum] Topic error:", (resp?.message || resp?.error)),
                  (t.disabled = !1),
                  (t.innerHTML = a));
            } catch (r) {
              (console.error("[Forum] Create topic form error:", r),
                window.LavdinNotifications &&
                typeof window.LavdinNotifications.showToast === "function"
                  ? window.LavdinNotifications.showToast(
                      "Chyba",
                      "Chyba spojenia.",
                    )
                  : console.error("[Forum] Connection error"),
                (t.disabled = !1),
                (t.innerHTML = a));
            } finally {
              delete e.dataset.submitting;
            }
          }
        });
    }
    r();
  }
  "loading" === document.readyState
    ? document.addEventListener("DOMContentLoaded", t)
    : t();
  window.addEventListener("lavdin:pageLoaded", t);
})();
