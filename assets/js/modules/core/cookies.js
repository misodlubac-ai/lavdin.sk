/**
 * Lavdin Cookie Consent Manager
 * ─────────────────────────────────────────────
 * Handles GDPR cookie preferences, Google Consent Mode v2, and UI banners.
 * SPA-Safe: Uses event delegation to survive AJAX DOM swaps.
 */

if (typeof window.CookieConsent === "undefined") {
  window.CookieConsent = {
    cookieName: "lavdin_cookies",
    // PROGRAMMER TODO / VERIFY BEFORE CHANGE: approved text says approximately 6 months, while the existing QA2 technical spec
    // contains a 31536000-second/365-day cookie example. Updated to 182 days (approx 6 months) as requested.
    expiryDays: 182,
    isBound: false,

    init: function () {
      const consent = this.getConsent();

      if (consent) {
        this.applyPreferences(consent.choices);
      } else {
        if (!document.getElementById("lavdin-booter")) {
          this.showBanner();
        }
      }

      this.bindEvents();
    },

    showBanner: function () {
      setTimeout(() => {
        const banner = document.getElementById("cookieBanner");
        if (banner) {
          // Adjust position if the live editor toolbar is active
          if (document.querySelector(".admin-live-editor")) {
            banner.style.bottom = "120px";
          }

          banner.style.display = "flex";
          banner.style.opacity = "";
          banner.style.visibility = "";

          // Trigger CSS transition
          setTimeout(() => banner.classList.add("active"), 50);
        }
      }, 50);
    },

    hideBanner: function () {
      const banner = document.getElementById("cookieBanner");
      if (banner) {
        banner.classList.remove("active");
        setTimeout(() => {
          banner.style.display = "none";
        }, 600); // Matches CSS transition duration
      }
    },

    bindEvents: function () {
      // Prevent attaching document-level listeners multiple times
      if (this.isBound) return;

      // 1. SPA Transitions: Hide banner during load, check after load
      document.addEventListener("lavdin:pageLoading", () => {
        const banner = document.getElementById("cookieBanner");
        if (banner) {
          banner.classList.remove("active");
          banner.style.opacity = '0';
          banner.style.visibility = 'hidden';
        }
      });

      document.addEventListener("lavdin:pageLoaded", () => {
        if (!this.getConsent()) {
          this.showBanner();
        }
      });

      // 2. Event Delegation for Buttons (Survives AJAX Swaps)
      document.addEventListener("click", (e) => {

        // UPDATE 1: Reject optional categories (necessary cookies remain active).
        if (e.target.closest("#rejectOptionalCookies") || e.target.closest("#rejectOptionalCookiesModal")) {
          e.preventDefault();
          this.setConsent({ functional: true, analytical: false, marketing: false });
          this.hideBanner();
          if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
            const modalEl = document.getElementById("cookieSettingsModal");
            if (modalEl) bootstrap.Modal.getInstance(modalEl)?.hide();
          }
        }

        // Accept All Cookies
        if (e.target.closest("#acceptAllCookies") || e.target.closest("#acceptAllCookiesModal")) {
          e.preventDefault();
          this.setConsent({
            functional: true,
            analytical: true,
            marketing: true,
          });
          this.hideBanner();
          // UPDATE 1 AUDIT: when "Prijať všetko" is clicked inside the existing settings modal, close that modal too.
          if (e.target.closest("#acceptAllCookiesModal") && typeof bootstrap !== "undefined" && bootstrap.Modal) {
            const modalEl = document.getElementById("cookieSettingsModal");
            if (modalEl) bootstrap.Modal.getInstance(modalEl)?.hide();
          }
        }

        // Save Specific Settings
        if (e.target.closest("#saveCookieSettings")) {
          e.preventDefault();
          const analyticalCb = document.getElementById("cookieAnalytical");
          const marketingCb = document.getElementById("cookieMarketing");

          this.setConsent({
            functional: true,
            analytical: analyticalCb ? analyticalCb.checked : false,
            marketing: marketingCb ? marketingCb.checked : false,
          });

          this.hideBanner();

          // Safely hide the Bootstrap modal
          if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
            const modalEl = document.getElementById("cookieSettingsModal");
            if (modalEl) {
              const modalInstance = bootstrap.Modal.getInstance(modalEl);
              if (modalInstance) modalInstance.hide();
            }
          }
        }
      });

      // 3. Bootstrap Modal Events (These bubble up to the document in BS5)
      document.addEventListener("show.bs.modal", (e) => {
        if (e.target.id === "cookieSettingsModal") {
          this.hideBanner();
        }
      });

      document.addEventListener("hidden.bs.modal", (e) => {
        if (e.target.id === "cookieSettingsModal") {
          if (!this.getConsent()) {
            this.showBanner();
          }
        }
      });

      this.isBound = true;
    },

    setConsent: function (choices) {
      const date = new Date();
      date.setTime(date.getTime() + 24 * this.expiryDays * 60 * 60 * 1000);
      const expires = "expires=" + date.toUTCString();

      const consentData = JSON.stringify({
        version: "1.0",
        choices: choices,
        timestamp: new Date().getTime(),
      });

      // Handle root domain cookie setting (e.g., .lavdin.sk)
      const hostname = window.location.hostname;
      let domainString = "";

      if (!/^[0-9\.]+$/.test(hostname) && hostname !== 'localhost') {
        const parts = hostname.split('.');
        if (parts.length >= 2) {
          // Note: This logic works for .com/.sk, but may behave oddly on .co.uk TLDs
          domainString = "domain=." + parts.slice(-2).join('.') + ";";
        }
      }

      document.cookie = `${this.cookieName}=${btoa(consentData)};${expires};${domainString}path=/;SameSite=Lax`;

      // Also set the simple lavdin_consent cookie for server-side reading and Consent Mode init
      const consentSimple = `v1|analytics:${choices.analytical ? '1' : '0'}|marketing:${choices.marketing ? '1' : '0'}`;
      document.cookie = `lavdin_consent=${encodeURIComponent(consentSimple)};${expires};${domainString}path=/;SameSite=Lax`;

      this.applyPreferences(choices);
    },

    getConsent: function () {
      const namePrefix = this.cookieName + "=";
      const cookies = document.cookie.split(";");

      for (let i = 0; i < cookies.length; i++) {
        let cookie = cookies[i].trim();
        if (cookie.indexOf(namePrefix) === 0) {
          try {
            const encodedData = cookie.substring(namePrefix.length);
            return JSON.parse(atob(encodedData));
          } catch (err) {
            console.warn("Lavdin Cookie parse error:", err);
            return null;
          }
        }
      }
      return null;
    },

    applyPreferences: function (choices) {
      // 1. Google Consent Mode v2
      if (typeof window.gtag === "function") {
        window.gtag("consent", "update", {
          ad_storage: choices.marketing ? "granted" : "denied",
          ad_user_data: choices.marketing ? "granted" : "denied",
          ad_personalization: choices.marketing ? "granted" : "denied",
          analytics_storage: choices.analytical ? "granted" : "denied",
        });
      }

      // 2. Notify GTM of consent change (must be AFTER gtag consent update)
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push({
        event: 'lavdin_consent_update',
        analytics_consent: !!choices.analytical,
        marketing_consent: !!choices.marketing
      });

      // 3. Trigger conditional scripts
      if (choices.analytical && typeof window.initAnalytics === "function") {
        window.initAnalytics();
      }

      if (choices.marketing && typeof window.initMarketing === "function") {
        window.initMarketing();
      }
    }
  };

  // Initialization trigger
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => window.CookieConsent.init());
  } else {
    window.CookieConsent.init();
  }
}
/*
LAVDIN UPDATE 1+2 — ARCHÍV PÔVODNÉHO KÓDU (NEAKTÍVNY)
Zdroj: pôvodný Archive.zip.
Účel: zachovať presný odstránený/nahradený kód spolu s dôvodom zmeny pre ručné rozhodnutie programátora.
Aktívny kód sa nachádza vyššie v súbore; tento archív je NEAKTÍVNY a nesmie sa automaticky obnovovať.
Pri návrate starého kódu treba najprv odstrániť alebo zosúladiť aktuálnu náhradu, aby nevznikla duplicitná logika.

--- OLD-CODE HUNK 001 | REPLACED | Archive.zip lines 81-81 ---
DÔVOD / ROZHODNUTIE: UPDATE 1 AUDIT: when "Prijať všetko" is clicked inside the existing settings modal, close that modal too.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 110-110.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
        if (e.target.closest("#acceptAllCookies")) {
----- END ORIGINAL CODE -----

*/
