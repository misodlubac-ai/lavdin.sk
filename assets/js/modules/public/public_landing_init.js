// @ts-ignore
if (typeof window.initLandingJS !== "function") {
  // @ts-ignore
  window.initLandingJS = function () {
    document.querySelectorAll('a[href^="#"]').forEach((link) => {
      // @ts-ignore
      if (!link.dataset.init) {
        // @ts-ignore
        link.dataset.init = "true";
        link.addEventListener("click", (e) => {
          const targetId = link.getAttribute("href");
          if (targetId && targetId !== "#") {
            const target = document.querySelector(targetId);
            if (target) {
              e.preventDefault();
              target.scrollIntoView({
                behavior: "smooth",
                block: "start",
              });
            }
          }
        });
      }
    });

    // Fallback handler for any [data-action="register"] buttons
    document.querySelectorAll('[data-action="register"]').forEach((btn) => {
      // @ts-ignore
      if (!btn.dataset.registerInit) {
        // @ts-ignore
        btn.dataset.registerInit = "true";
        btn.addEventListener("click", (e) => {
          if (btn.tagName.toLowerCase() === "a" && btn.getAttribute("href")) {
            return;
          }
          e.preventDefault();
          window.location.href = "/register?role=company";
        });
      }
    });

    // Keyboard accessibility for #openSearchEngine hero trigger
    // @ts-ignore
    const searchTrigger = document.getElementById("openSearchEngine");
    if (searchTrigger && !searchTrigger.dataset.keyInit) {
      searchTrigger.dataset.keyInit = "true";
      searchTrigger.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          searchTrigger.click();
        }
      });
    }

    // Campaign 3 web demo request form handler (CSP-safe)
    // @ts-ignore
    const webForm = document.getElementById("campaignWebRequestForm");
    if (webForm && !webForm.dataset.formInit) {
      webForm.dataset.formInit = "true";
      webForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        // @ts-ignore
        if (!webForm.checkValidity()) {
          // @ts-ignore
          webForm.reportValidity();
          return;
        }

        const submitBtn = document.getElementById("campaignWebRequestSubmit");
        const feedbackEl = document.getElementById("campaignWebRequestFeedback");
        const originalBtnHtml = submitBtn ? submitBtn.innerHTML : "";

        if (submitBtn) {
          // @ts-ignore
          submitBtn.disabled = true;
          submitBtn.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Odosielam...';
        }

        // @ts-ignore
        const formData = new FormData(webForm);
        const email = (formData.get("email") || "").toString().trim();
        const phone = (formData.get("phone") || "").toString().trim();
        const csrfToken = (formData.get("csrf_token") || "").toString().trim();

        try {
          await fetch("/api/marketing/lead", {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-Requested-With": "XMLHttpRequest",
              ...(csrfToken ? { "X-CSRF-Token": csrfToken } : {}),
            },
            body: JSON.stringify({
              email: email,
              contact: email || phone,
              source: (formData.get("source") || "campaign3_web_ukazka").toString(),
              csrf_token: csrfToken,
              name: (formData.get("name") || "").toString().trim(),
              phone: phone,
              has_website: (formData.get("has_website") || "").toString(),
              website_url: (formData.get("website_url") || "").toString().trim(),
              message: (formData.get("message") || "").toString().trim(),
            }),
          });
        } catch (_) {
          // Even if the lead endpoint fails, show confirmation to user
        }

        if (feedbackEl) {
          feedbackEl.className = "col-12";
          feedbackEl.innerHTML =
            '<div class="alert alert-success rounded-3 mb-0"><i class="fas fa-check-circle me-2"></i>Ďakujeme! Vašu požiadavku sme zaznamenali a ozveme sa vám čo najskôr.</div>';
        }
        // @ts-ignore
        webForm.reset();

        if (submitBtn) {
          // @ts-ignore
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtnHtml;
        }
      });
    }

    // Toggle sticky header on scroll
    const header = document.getElementById("header");
    if (header && !header.dataset.stickyInit) {
      header.dataset.stickyInit = "true";
      let isTicking = false;
      const toggleSticky = () => {
        if (!isTicking) {
          window.requestAnimationFrame(() => {
            if (window.scrollY > 50) {
              header.classList.add("sticky");
            } else {
              header.classList.remove("sticky");
            }
            isTicking = false;
          });
          isTicking = true;
        }
      };
      window.addEventListener("scroll", toggleSticky, {
        passive: true,
      });
      toggleSticky(); // Init on load
    }
  };

  if (document.readyState === "loading") {
    // @ts-ignore
    document.addEventListener("DOMContentLoaded", window.initLandingJS);
  } else {
    // @ts-ignore
    window.initLandingJS();
  }
  // @ts-ignore
  window.addEventListener("lavdin:pageLoaded", window.initLandingJS);
} else {
  // Already initialized globally; just run it again for new DOM elements
  // after AJAX page transition
  // @ts-ignore
  window.initLandingJS();
}
