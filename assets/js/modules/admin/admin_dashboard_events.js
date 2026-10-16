(function () {
  "use strict";

  // 1. SPA Cleanup: Remove old listeners on dynamic page navigation
  if (window._lavdinVendorAbortController) {
    window._lavdinVendorAbortController.abort();
  }
  window._lavdinVendorAbortController = new AbortController();
  const { signal } = window._lavdinVendorAbortController;

  // 2. Global Event Delegation (Click)
  document.addEventListener(
    "click",
    async function (e) {
      // --- Action: Update Reservation ---
      const actionBtn = e.target.closest(".vendor-action-btn");
      if (actionBtn) {
        e.preventDefault();
        const id = actionBtn.dataset.id;
        const action = actionBtn.dataset.action;
        actionBtn.disabled = true;

        try {
          const res = await fetch("/api/company_update_reservation", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
              reservation_id: id,
              status: action,
              csrf_token:
                document.querySelector('meta[name="csrf-token"]')?.content ||
                "" ||
                document.querySelector('meta[name="csrf-token"]')?.content ||
                "" ||
                "",
            }),
          });
          const json = await res.json();
          if (json.success) location.reload();
          else alert(json.error || "Chyba");
        } catch (err) {
          alert("Chyba pripojenia");
        }
        actionBtn.disabled = false;
      }

      // --- Action: Upgrade to Premium ---
      const upgradeBtn = e.target.closest("#confirmUpgradeBtn");
      if (upgradeBtn) {
        e.preventDefault();
        upgradeToCompany(upgradeBtn);
      }
    },
    { signal },
  );

  // 3. Global Event Delegation (Change)
  document.addEventListener(
    "change",
    async function (e) {
      const switchEl = e.target.closest("#vendorLiveSwitch");
      if (switchEl) {
        const isLive = switchEl.checked;
        const label = document.getElementById("liveStatusLabel");
        const originalHtml = label.innerHTML;

        label.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        switchEl.disabled = true;

        try {
          const res = await fetch("/api/company/toggle-live", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
              is_live: isLive,
              csrf_token:
                document.querySelector('meta[name="csrf-token"]')?.content ||
                "" ||
                document.querySelector('meta[name="csrf-token"]')?.content ||
                "" ||
                "",
            }),
          });
          const json = await res.json();
          if (json.success) {
            if (json.is_live) {
              label.style.color = "#ef4444";
              label.innerHTML =
                '<i class="fas fa-circle me-1" style="animation: pulse 2s infinite;"></i> Live';
            } else {
              label.style.color = "#64748b";
              label.innerHTML = "Offline";
            }
          } else {
            alert(json.error || "Chyba pri aktualizácii stavu.");
            switchEl.checked = !isLive;
            label.innerHTML = originalHtml;
          }
        } catch (err) {
          alert("Chyba pripojenia");
          switchEl.checked = !isLive;
          label.innerHTML = originalHtml;
        }
        switchEl.disabled = false;
      }
    },
    { signal },
  );

  // 4. Upgrade Logic Helper
  async function upgradeToCompany(btn) {
    btn.disabled = true;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Inovuje sa...';

    try {
      const res = await fetch("/api/company/upgrade", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
        body: JSON.stringify({
          csrf_token:
            document.querySelector('meta[name="csrf-token"]')?.content ||
            "" ||
            document.querySelector('meta[name="csrf-token"]')?.content ||
            "" ||
            "",
        }),
      });
      const json = await res.json();

      if (json.success) {
        window.location.href =
          json.redirect || (json.data && json.data.redirect) || "/admin/";
      } else {
        if (
          json.error ===
          "Pre prechod na Premium účet je nutné overiť platobnú kartu."
        ) {
          btn.innerHTML =
            '<i class="fas fa-spinner fa-spin me-2"></i>Pripravuje sa overenie...';
          const verifyRes = await fetch("/api/company/verify", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
              csrf_token:
                document.querySelector('meta[name="csrf-token"]')?.content ||
                "" ||
                document.querySelector('meta[name="csrf-token"]')?.content ||
                "" ||
                "",
            }),
          });
          const verifyJson = await verifyRes.json();
          if (verifyJson.success && (verifyJson.data?.url || verifyJson.url)) {
            window.location.href = verifyJson.data?.url || verifyJson.url;
          } else {
            alert(verifyJson.error || "Chyba pri príprave overenia");
            btn.disabled = false;
            btn.innerHTML = originalText;
          }
        } else {
          alert(json.error || "Chyba pri inovácii");
          btn.disabled = false;
          btn.innerHTML = originalText;
        }
      }
    } catch (e) {
      alert("Chyba pripojenia");
      btn.disabled = false;
      btn.innerHTML = originalText;
    }
  }

  // 5. Initialization Logic (Modals, Polls, Tutorials)
  function initVendorDashboard() {
    const companyData = window.LAVDIN?.COMPANY_DATA || {};
    const upgradeBtn = document.getElementById("confirmUpgradeBtn");

    if (companyData.isVerified) {
      const upgradeModalEl = document.getElementById("premiumUpgradeModal");
      if (upgradeModalEl && typeof bootstrap !== "undefined") {
        try {
          bootstrap.Modal.getOrCreateInstance(upgradeModalEl).show();
        } catch (e) {
          console.warn("LAVDIN: Failed to show modal via JS", e);
        }
      }
    }

    if (companyData.verificationSuccess) {
      if (window.history.replaceState) {
        const url = new URL(window.location);
        url.searchParams.delete("verification");
        window.history.replaceState({}, document.title, url);
      }

      if (upgradeBtn) {
        const overlay = document.createElement("div");
        overlay.style =
          "position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(255,255,255,0.95);z-index:9999;display:flex;flex-direction:column;align-items:center;justify-content:center;";
        overlay.innerHTML =
          '<i class="fas fa-circle-notch fa-spin fa-3x text-primary mb-3"></i><h4 class="fw-bold">Pripravujeme váš Premium účet...</h4><p class="text-muted">Prosím, čakajte. Komunikujeme s bankou a overujeme údaje.</p>';
        document.body.appendChild(overlay);

        let attempts = 0;
        const pollUpgrade = async () => {
          try {
            const res = await fetch("/api/company/upgrade", {
              method: "POST",
              headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
              },
              body: JSON.stringify({
                csrf_token:
                  document.querySelector('meta[name="csrf-token"]')?.content ||
                  "" ||
                  document.querySelector('meta[name="csrf-token"]')?.content ||
                  "" ||
                  "",
              }),
            });
            const json = await res.json();

            if (json.success) {
              window.location.href =
                json.redirect || (json.data && json.data.redirect) || "/admin/";
            } else if (
              json.error ===
              "Pre prechod na Premium účet je nutné overiť platobnú kartu."
            ) {
              attempts++;
              if (attempts < 15) {
                setTimeout(pollUpgrade, 2000);
              } else {
                overlay.remove();
                alert(
                  'Overenie trvá dlhšie ako zvyčajne. Vaša karta sa overuje, skúste kliknúť na "Som pripravený" o chvíľu.',
                );
              }
            } else {
              overlay.remove();
              alert(json.error || "Chyba pri inovácii");
            }
          } catch (e) {
            attempts++;
            if (attempts < 15) setTimeout(pollUpgrade, 2000);
          }
        };
        setTimeout(pollUpgrade, 1500);
      }
    }

    // Tutorial
    if (
      typeof LavdinTutorial !== "undefined" &&
      localStorage.getItem("lavdin_tutorial_completed_index") !== "true"
    ) {
      const tutorialsMapArray = [
        {
          title: "Vitajte vo svojom ovládacom paneli! 🎉",
          content:
            "Toto je vaše nové predajné centrum. Odtiaľto budete spravovať rezervácie, sledovať výkonnosť a komunikovať so zákazníkmi.",
          placement: "bottom",
        },
      ];

      if (companyData.pct < 100) {
        tutorialsMapArray.push({
          element: "#tour-profile-health",
          title: "Vylaďte svoj profil k dokonalosti",
          content:
            "Zákazníci milujú kompletné profily. Predajcovia so 100% vyplneným profilom získavajú až 3x viac rezervácií. Zvýšte svoje skóre dokončením týchto úloh.",
          placement: "bottom",
        });
      }

      tutorialsMapArray.push(
        {
          element: "#tour-premium-analytics",
          title: "Odhaľte skrytý potenciál",
          content:
            "Chcete vedieť, koľko ľudí vidí váš profil? Pokročilé štatistiky vám presne ukážu, kde strácate zákazníkov. Odomknite si ich s balíkom Premium.",
          placement: "top",
        },
        {
          title: "Všetko je pripravené!",
          content:
            "Teraz je to len na vás. Ak si chcete vyskúšať všetky výhody naplno, kliknite na Odomknúť Premium a získajte prvých 21 dní úplne zadarmo.",
          placement: "bottom",
        },
      );

      setTimeout(() => {
        new LavdinTutorial({ index: tutorialsMapArray }).start();
      }, 500);
    }
  }

  if (!window._lavdinAdminDashboardEventsBound) {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", initVendorDashboard);
    } else {
      initVendorDashboard();
    }

    window.addEventListener("lavdin:pageLoaded", initVendorDashboard);
    window._lavdinAdminDashboardEventsBound = true;
  }
})();
