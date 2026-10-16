/**
 * Lavdin Login Confirmation
 * Polls for pending login challenges and shows a modal to approve or deny them.
 */
function initLoginConfirmation() {
  // Only run if user is logged in
  if (typeof window.IS_LOGGED_IN === "undefined" || !window.IS_LOGGED_IN) {
    return;
  }

  let isPolling = false;
  let activeChallengeId = null;
  let consecutiveErrors = 0;

  const pollChallenges = async () => {
    if (isPolling || activeChallengeId) return;
    if (typeof document !== "undefined" && document.hidden) return;
    if (typeof navigator !== "undefined" && !navigator.onLine) return;
    isPolling = true;

    try {
      const res = await fetch("/api/security/pending-challenges", {
        headers: {
          "Accept": "application/json",
          "X-Requested-With": "XMLHttpRequest"
        },
        credentials: "same-origin",
        cache: "no-store"
      });

      if (!res.ok) {
        return;
      }

      const data = await res.json();
      consecutiveErrors = 0;

      let challenge = null;
      const challengesList = data.challenges || data.data?.challenges;
      if (Array.isArray(challengesList) && challengesList.length > 0) {
        challenge = challengesList[0];
      } else if (data.data?.has_challenge && (data.data.challenge_id || data.data.id)) {
        challenge = {
          id: data.data.challenge_id || data.data.id,
          ip_address: data.data.ip_address || '',
          browser_os: data.data.browser_os || 'Neznáme zariadenie',
          created_at: data.data.created_at || new Date().toISOString()
        };
      }

      if (challenge) {
        showChallengeModal(challenge);
      }
    } catch (err) {
      consecutiveErrors++;
      if (err && err.name === 'AbortError') return;
      if (consecutiveErrors === 1) {
        console.warn("[Lavdin] Login challenge check unavailable:", err?.message || err);
      }
    } finally {
      isPolling = false;
    }
  };

  const showChallengeModal = (challenge) => {
    activeChallengeId = challenge.id;

    // Remove existing if any
    const existing = document.getElementById("loginConfirmationModal");
    if (existing) {
      if (typeof bootstrap !== "undefined") {
        const oldModal = bootstrap.Modal.getInstance(existing);
        if (oldModal) oldModal.dispose();
      }
      existing.remove();
      // Clean up any leftover backdrops
      document.querySelectorAll(".modal-backdrop").forEach((b) => b.remove());
    }

    const modalHtml = `
            <div class="modal fade" id="loginConfirmationModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header border-0 bg-primary bg-opacity-10 text-primary">
                            <h5 class="modal-title fw-bold">
                                <i class="fas fa-shield-alt me-2"></i> Nové prihlásenie
                            </h5>
                        </div>
                        <div class="modal-body text-center p-4">
                            <div class="mb-4">
                                <div class=" rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                    <i class="fas fa-laptop text-muted fa-2x"></i>
                                </div>
                                <h5 class="fw-bold mb-1">Niekto sa pokúša prihlásiť</h5>
                                <p class="text-muted small mb-0">do vášho účtu z nového zariadenia.</p>
                            </div>
                            
                            <div class=" rounded-3 p-3 text-start mb-4">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-globe text-muted me-2" style="width: 20px"></i>
                                    <span class="small fw-500">${challenge.ip_address}</span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-desktop text-muted me-2" style="width: 20px"></i>
                                    <span class="small fw-500">${challenge.browser_os}</span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <i class="far fa-clock text-muted me-2" style="width: 20px"></i>
                                    <span class="small fw-500">${new Date(challenge.created_at).toLocaleTimeString("sk-SK")}</span>
                                </div>
                            </div>
                            
                            <p class="small fw-bold mb-4 text-dark">Ste to vy?</p>
                            
                            <div class="d-flex gap-2">
                                <button type="button" id="btnDenyChallenge" class="btn btn-outline-danger w-50 py-2 fw-bold">
                                    <i class="fas fa-times me-1"></i> Zamietnuť
                                </button>
                                <button type="button" id="btnApproveChallenge" class="btn btn-success w-50 py-2 fw-bold">
                                    <i class="fas fa-check me-1"></i> Povoliť
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

    document.body.insertAdjacentHTML("beforeend", modalHtml);
    const modalEl = document.getElementById("loginConfirmationModal");

    document
      .getElementById("btnDenyChallenge")
      .addEventListener("click", () => {
        respondToChallenge(challenge.id, "deny");
      });

    document
      .getElementById("btnApproveChallenge")
      .addEventListener("click", () => {
        respondToChallenge(challenge.id, "approve");
      });

    if (typeof bootstrap !== "undefined") {
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
    } else {
      // Fallback if bootstrap JS is not loaded
      modalEl.classList.add("show");
      modalEl.style.display = "block";
      const backdrop = document.createElement("div");
      backdrop.className = "modal-backdrop fade show";
      document.body.appendChild(backdrop);
    }
  };

  window.respondToChallenge = async (challengeId, action) => {
    const btnApprove = document.getElementById("btnApproveChallenge");
    const btnDeny = document.getElementById("btnDenyChallenge");

    if (btnApprove) btnApprove.disabled = true;
    if (btnDeny) btnDeny.disabled = true;

    if (action === "approve" && btnApprove) {
      btnApprove.innerHTML =
        '<i class="fas fa-spinner fa-spin me-1"></i> Povoľujem...';
    } else if (action === "deny" && btnDeny) {
      btnDeny.innerHTML =
        '<i class="fas fa-spinner fa-spin me-1"></i> Zamietam...';
    }

    try {
      const formData = new FormData();
      formData.append("challenge_id", challengeId);
      formData.append("action", action === "deny" ? "reject" : action);
      formData.append(
        "csrf_token",
        document.querySelector('meta[name="csrf-token"]')?.content ||
          "" ||
          "",
      );

      const res = await fetch("/api/security/device-approve", {
        method: "POST",
        body: formData,
      });
      const data = await res.json();

      if (data.success) {
        const modalEl = document.getElementById("loginConfirmationModal");
        if (typeof bootstrap !== "undefined" && modalEl) {
          const modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) {
            modalEl.addEventListener(
              "hidden.bs.modal",
              () => {
                modal.dispose();
                modalEl.remove();
                document
                  .querySelectorAll(".modal-backdrop")
                  .forEach((b) => b.remove());
                document.body.classList.remove("modal-open");
                document.body.style.removeProperty("overflow");
                document.body.style.removeProperty("padding-right");
              },
              { once: true },
            );
            modal.hide();
          } else {
            modalEl.remove();
            document
              .querySelectorAll(".modal-backdrop")
              .forEach((b) => b.remove());
          }
        } else if (modalEl) {
          modalEl.remove();
          document
            .querySelectorAll(".modal-backdrop")
            .forEach((b) => b.remove());
        }

        if (action === "approve") {
          console.log("Prihlásenie povolené.");
        }
      } else {
        alert(data.error || "Nastala chyba pri odpovedi na výzvu.");
        if (btnApprove) {
          btnApprove.disabled = false;
          btnApprove.innerHTML = '<i class="fas fa-check me-1"></i> Povoliť';
        }
        if (btnDeny) {
          btnDeny.disabled = false;
          btnDeny.innerHTML = '<i class="fas fa-times me-1"></i> Zamietnuť';
        }
      }
    } catch (err) {
      console.error("Error responding to challenge", err);
      alert("Chyba spojenia.");
      if (btnApprove) {
        btnApprove.disabled = false;
        btnApprove.innerHTML = '<i class="fas fa-check me-1"></i> Povoliť';
      }
      if (btnDeny) {
        btnDeny.disabled = false;
        btnDeny.innerHTML = '<i class="fas fa-times me-1"></i> Zamietnuť';
      }
    } finally {
      activeChallengeId = null;
    }
  };

  // Poll every 10 seconds (only if tab visible)
  if (window._lavdinChallengePoller)
    clearInterval(window._lavdinChallengePoller);
  window._lavdinChallengePoller = setInterval(() => {
    if (typeof document !== "undefined" && !document.hidden) {
      pollChallenges();
    }
  }, 10000);

  // Listen to realtime Pusher event for instant popup
  let pusherRetries = 0;
  const bindPusher = () => {
    if (
      window.lavdinGlobalPusher &&
      window.LAVDIN_PUSHER &&
      window.LAVDIN_PUSHER.channel
    ) {
      const channel = window.lavdinGlobalPusher.subscribe(
        window.LAVDIN_PUSHER.channel,
      );
      // Prevent binding multiple times if this runs again
      channel.unbind("new_login_challenge");
      channel.bind("new_login_challenge", (challenge) => {
        if (!activeChallengeId || activeChallengeId !== challenge.id) {
          showChallengeModal(challenge);
        }
      });
    } else if (pusherRetries < 20) {
      pusherRetries++;
      setTimeout(bindPusher, 1500);
    }
  };

  bindPusher();
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initLoginConfirmation);
} else {
  initLoginConfirmation();
}
window.addEventListener("lavdin:pageLoaded", initLoginConfirmation);
