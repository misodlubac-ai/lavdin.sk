/**
 * Lavdin Authentication Module
 * ─────────────────────────────────────────────
 * Handles client login, unverified email routing, and PGP 2FA for admins.
 */
const LavdinAuth = {

  handleClientLogin: async (event) => {
    event.preventDefault();

    const formEl = event.target;
    const submitBtn = formEl.querySelector('button[type="submit"]');
    const errorBox = formEl.querySelector(".client-login-error");
    const formData = new FormData(formEl);

    // 1. Loading State
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.dataset.oldText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Čakajte...';
    }
    if (errorBox) {
      errorBox.style.display = "none";
    }

    try {
      // 2. Execute Request
      const response = await fetch("/api/auth/login", {
        method: "POST",
        body: formData
      });

      const contentType = response.headers.get("content-type");
      if (!contentType || !contentType.includes("application/json")) {
        const rawText = await response.text();
        // If the server rejected it via firewall/CSRF and returned HTML
        if (rawText.toLowerCase().includes("csrf") || response.status === 403) {
          throw new Error("CSRF_EXPIRED");
        }
        throw new Error("Server returned non-JSON response.");
      }

      const result = await response.json();

      // 3. Handle Success Scenarios
      if (result.success) {

        // Scenario A: PGP 2FA Required for Superadmins
        const requiresPgp = result.data?.pgp_required || result.pgp_required;
        if (requiresPgp) {
          const challenge = result.data?.challenge || result.challenge;
          LavdinAuth.renderPgpChallenge(formEl, challenge);
          return;
        }

        // Scenario A2: Device Verification Challenge
        const requiresChallenge = result.data?.login_challenge || result.login_challenge;
        if (requiresChallenge) {
          const challengeToken = result.data?.challenge_token || result.challenge_token;
          LavdinAuth.renderDeviceChallenge(formEl, challengeToken);
          return;
        }

        // Scenario B: Standard Login Success
        let redirectUrl = result.data?.redirect || result.redirect || "/app/client/user/";

        // Domain Check: If on a custom tenant domain, stay on current page instead of redirecting to panel
        const isCoreDomain = /^(www\.|panel\.|forum\.|chat\.)?lavdin\.(sk|com|cz)$/.test(window.location.hostname) || window.location.hostname === "localhost";
        if (!isCoreDomain) {
          redirectUrl = window.location.href;
        }

        // Trigger UI Loader and Redirect
        if (window.LavdinLoader && typeof window.LavdinLoader.show === "function") {
          window.LavdinLoader.show("Pripravujem prostredie...");
          setTimeout(() => {
            window.location.href = redirectUrl;
          }, 600);
        } else {
          window.location.href = redirectUrl;
        }

      } else {
        // 4. Handle Controlled Server Errors

        // Scenario C: Email Not Verified
        const isUnverified = result.data?.unverified;
        if (isUnverified && result.data?.redirect) {
          if (errorBox) {
            errorBox.innerHTML = `${result.error || "Váš e-mail nie je overený."} <br><span class="small font-normal">Presmerovávam na overenie...</span>`;
            errorBox.style.display = "block";
          }
          setTimeout(() => {
            window.location.href = result.data.redirect;
          }, 1500);
          return; // Do not reset button, we are redirecting
        }

        // Scenario D: Standard Credential Error
        if (errorBox) {
          errorBox.textContent = result.error || "Chyba pri prihlásení.";
          errorBox.style.display = "block";
        }
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = submitBtn.dataset.oldText || "Prihlásiť sa";
        }
      }

    } catch (error) {
      console.error("Login error:", error);

      if (errorBox) {
        if (error.message === "CSRF_EXPIRED" || error.message.includes("CSRF")) {
          errorBox.textContent = "Relácia vypršala. Prosím, obnovte stránku (F5).";
        } else {
          errorBox.textContent = "Chyba spojenia so serverom.";
        }
        errorBox.style.display = "block";
      }

      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = submitBtn.dataset.oldText || "Prihlásiť sa";
      }
    }
  },

  renderDeviceChallenge: (formEl, challengeToken) => {
    formEl.innerHTML = `
        <div class="alert alert-info border-0 small mb-4 rounded-1">
            <i class="fas fa-shield-alt me-2"></i> Zaznamenali sme nové zariadenie. Skontrolujte si email.
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold small text-muted">Overovací kód (6 číslic)</label>
            <input type="text" id="deviceChallengeCode" class="form-control px-3 py-3 font-monospace text-center fs-3 letter-spacing-5" maxlength="6" placeholder="000000" required autocomplete="off">
        </div>
        <button type="button" id="verifyDeviceBtn" class="btn btn-lavdin-primary w-100 py-3 fw-bold">
            Overiť a pokračovať <i class="fas fa-arrow-right ms-2 opacity-75"></i>
        </button>
    `;

    const codeInput = document.getElementById('deviceChallengeCode');
    codeInput.focus();

    // Clear any existing interval first
    if (LavdinAuth.pollingInterval) clearInterval(LavdinAuth.pollingInterval);
    
    LavdinAuth.pollingInterval = setInterval(async () => {
      try {
        const pData = new FormData();
        pData.append('token', challengeToken);
        if ((document.querySelector('meta[name="csrf-token"]')?.content || '')) {
            pData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));
        }

        const res = await fetch('/api/security/device-status', {
          method: 'POST',
          body: pData
        });
        const data = await res.json();
        
        if (data.success && data.status === 'approved') {
          clearInterval(LavdinAuth.pollingInterval);
          if (data.pgp_required) {
             const modalEl = document.getElementById('loginConfirmationModal');
             if (modalEl) {
                 const modal = bootstrap?.Modal?.getInstance(modalEl);
                 if (modal) { modal.hide(); }
             }
             LavdinAuth.renderPgpChallenge(formEl, data.challenge);
          } else {
             window.location.href = data.redirect || '/';
          }
        } else if (data.rejected || data.timeout) {
          clearInterval(LavdinAuth.pollingInterval);
          alert(data.error || 'Prihlásenie zrušené.');
          window.location.reload();
        }
      } catch (e) {
        // Ignore network errors on polling
      }
    }, 3000);

    const verifyBtn = document.getElementById('verifyDeviceBtn');
    verifyBtn.addEventListener('click', async function () {
      const code = codeInput.value.trim();

      if (code.length !== 6) {
        alert('Prosím, zadajte 6-miestny kód.');
        return;
      }

      verifyBtn.disabled = true;
      verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Overujem...';

      const pData = new FormData();
      pData.append('token', challengeToken);
      pData.append('code', code);
      if ((document.querySelector('meta[name="csrf-token"]')?.content || '')) {
          pData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));
      }

      try {
        const res = await fetch('/api/auth/verify-login-code', {
          method: 'POST',
          body: pData
        });
        const data = await res.json();

        if (data.success) {
          if (data.data?.pgp_required || data.pgp_required) {
             const modalEl = document.getElementById('loginConfirmationModal');
             if (modalEl) {
                 const modal = bootstrap.Modal.getInstance(modalEl);
                 if (modal) { modal.hide(); }
             }
             LavdinAuth.renderPgpChallenge(formEl, data.data?.challenge || data.challenge);
          } else {
             window.location.href = data.data?.redirect || data.redirect || '/';
          }
        } else {
          alert(data.error || 'Neplatný kód.');
          verifyBtn.disabled = false;
          verifyBtn.innerHTML = 'Overiť a pokračovať <i class="fas fa-arrow-right ms-2 opacity-75"></i>';
        }
      } catch (err) {
        alert('Chyba spojenia pri overovaní kódu.');
        verifyBtn.disabled = false;
        verifyBtn.innerHTML = 'Overiť a pokračovať <i class="fas fa-arrow-right ms-2 opacity-75"></i>';
      }
    });
  },

  /**
   * Safely renders the PGP verification UI and binds the verification logic.
   * Extracted to prevent massive nesting and secure against DOM XSS.
   */
  renderPgpChallenge: (formEl, challengeString) => {
    // Safely construct HTML without injecting variables directly into strings
    formEl.innerHTML = `
        <div class="alert alert-warning border-0 small mb-4 rounded-1">
            <i class="fas fa-lock me-2"></i> PGP Dvojfaktorové overenie pre administrátora
        </div>
        <div class="mb-3">
            <label class="form-label fw-bold small text-muted">Výzva (Challenge)</label>
            <textarea id="pgpChallengeBox" class="form-control  font-monospace small" rows="3" readonly></textarea>
        </div>
        <div class="mb-4">
            <label class="form-label fw-bold small text-muted">Váš PGP Podpis</label>
            <textarea id="pgpSignatureInput" class="form-control font-monospace small" rows="5" placeholder="-----BEGIN PGP SIGNED MESSAGE-----..." required></textarea>
        </div>
        <button type="button" id="verifyPgpBtn" class="btn btn-lavdin-primary w-100 py-3 fw-bold">
            Overiť podpis <i class="fas fa-key ms-2 opacity-75"></i>
        </button>
    `;

    // SECURITY FIX: Safely inject the challenge using textContent, preventing DOM XSS
    document.getElementById("pgpChallengeBox").textContent = challengeString;

    // Bind verification event
    const verifyBtn = document.getElementById('verifyPgpBtn');
    verifyBtn.addEventListener('click', async function () {
      const sigInput = document.getElementById('pgpSignatureInput').value.trim();

      if (!sigInput) {
        alert('Prosím, zadajte PGP podpis.');
        return;
      }

      verifyBtn.disabled = true;
      verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Overujem...';

      const pData = new FormData();
      pData.append('signature', sigInput);

      try {
        const res = await fetch('/api/auth/verify-pgp-login', {
          method: 'POST',
          body: pData
        });
        const data = await res.json();

        if (data.success) {
          window.location.href = data.data?.redirect || data.redirect || '/superadmin/';
        } else {
          alert(data.error || 'Neplatný podpis.');
          verifyBtn.disabled = false;
          verifyBtn.innerHTML = 'Overiť podpis <i class="fas fa-key ms-2 opacity-75"></i>';
        }
      } catch (err) {
        alert('Chyba spojenia pri overovaní podpisu.');
        verifyBtn.disabled = false;
        verifyBtn.innerHTML = 'Overiť podpis <i class="fas fa-key ms-2 opacity-75"></i>';
      }
    });
  },
  
  clearPollingInterval: () => {
      if (LavdinAuth.pollingInterval) {
          clearInterval(LavdinAuth.pollingInterval);
          LavdinAuth.pollingInterval = null;
      }
  }
};

window.LavdinAuth = LavdinAuth;