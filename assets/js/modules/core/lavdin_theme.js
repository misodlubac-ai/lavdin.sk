/**
 * Lavdin Theme Manager
 * ─────────────────────────────────────────────
 * Handles light/dark mode persistence and UI updates.
 * SPA-Safe: Uses event delegation and re-syncs on page load.
 */
const LavdinTheme = (() => {
  const THEME_KEY = "lavdin-theme";

  const updateUI = (theme) => {
    document
      .querySelectorAll(".theme-icon, .theme-icon-mobile")
      .forEach((icon) => {
        if (theme === "dark") {
          icon.classList.remove("fa-moon", "text-theme-main", "text-primary");
          icon.classList.add("fa-sun", "text-warning");
        } else {
          icon.classList.remove("fa-sun", "text-warning");
          icon.classList.add("fa-moon");
          if (icon.closest("#mobileThemeToggleBtn")) {
            icon.classList.add("text-primary");
          } else {
            icon.classList.add("text-theme-main");
          }
        }
      });

    document.querySelectorAll(".theme-text").forEach((text) => {
      text.textContent = theme === "dark" ? "Svetlý režim" : "Tmavý režim";
    });

    const label =
      theme === "dark" ? "Prepnúť na svetlý režim" : "Prepnúť na tmavý režim";
    const selectors =
      "#themeToggleBtn, #themeToggleBtnGuest, #mobileThemeToggleBtn, #mobileHeaderThemeToggleBtn, .theme-toggle-container";
    document.querySelectorAll(selectors).forEach((btn) => {
      btn.setAttribute("aria-label", label);
      btn.setAttribute("title", label);
    });
  };

  const applyTheme = (theme) => {
    const isDark = theme === "dark";
    const mode = isDark ? "dark" : "light";
    document.documentElement.setAttribute("data-theme", mode);
    document.documentElement.setAttribute("data-bs-theme", mode);
    
    // Fallback classes for backwards compatibility
    if (isDark) {
        document.documentElement.classList.remove("light-theme");
        document.documentElement.classList.add("dark-theme");
        document.body.classList.remove("light-theme");
        document.body.classList.add("dark-theme");
    } else {
        document.documentElement.classList.remove("dark-theme");
        document.documentElement.classList.add("light-theme");
        document.body.classList.remove("dark-theme");
        document.body.classList.add("light-theme");
    }

    updateUI(theme);
  };


  const init = () => {
    if (typeof window.initLavdinConfig === "function") {
      window.initLavdinConfig();
    }

    if (window.LAVDIN_FORCE_DARK_THEME) {
      applyTheme("dark");
    } else if (window.LAVDIN_FORCE_LIGHT_THEME) {
      applyTheme("light");
    } else {
      let storedTheme = localStorage.getItem(THEME_KEY);
      if (!storedTheme) {
        storedTheme =
          window.matchMedia &&
          window.matchMedia("(prefers-color-scheme: dark)").matches
            ? "dark"
            : "light";
      }
      applyTheme(storedTheme);
    }
  };

  const toggleTheme = (e) => {
    if (window.LAVDIN_FORCE_LIGHT_THEME || window.LAVDIN_FORCE_DARK_THEME)
      return;
    if (e && e.preventDefault) e.preventDefault();

    const isDark =
      document.documentElement.getAttribute("data-bs-theme") === "dark";
    const newTheme = isDark ? "light" : "dark";

    localStorage.setItem(THEME_KEY, newTheme);
    applyTheme(newTheme);

    // Remove transition lock after animation completes
    setTimeout(() => {
      document.documentElement.style.transition = "";
      document.body.style.transition = "";
    }, 300);
  };

  return { init, toggleTheme, applyTheme, updateUI };
})();

window.LavdinTheme = LavdinTheme;

// ─── SPA-SAFE BINDINGS ───

// Prevent double-binding if script is evaluated twice
if (!window._lavdinThemeBound) {
  // 1. Event Delegation for Toggle Buttons (Survives AJAX DOM Swaps)
  document.addEventListener("click", (e) => {
    const toggleBtn = e.target.closest(
      "#themeToggleBtn, #themeToggleBtnGuest, #mobileThemeToggleBtn, #mobileHeaderThemeToggleBtn, .theme-toggle-container",
    );
    if (toggleBtn) {
      window.LavdinTheme.toggleTheme(e);
    }
  });

  // 2. Listen for OS-level theme changes natively
  if (window.matchMedia) {
    window
      .matchMedia("(prefers-color-scheme: dark)")
      .addEventListener("change", (e) => {
        // Only auto-switch if the user hasn't explicitly saved a preference or forced a theme
        if (
          !localStorage.getItem("lavdin-theme") &&
          !window.LAVDIN_FORCE_DARK_THEME &&
          !window.LAVDIN_FORCE_LIGHT_THEME
        ) {
          window.LavdinTheme.applyTheme(e.matches ? "dark" : "light");
        }
      });
  }

  // 3. MutationObserver to handle dynamically injected elements (AJAX/Pjax)
  const observer = new MutationObserver((mutations) => {
    let shouldUpdate = false;
    for (const mutation of mutations) {
      if (mutation.addedNodes.length) {
        for (const node of mutation.addedNodes) {
          if (node.nodeType === 1) {
            if (node.classList && (node.classList.contains('theme-icon') || node.classList.contains('theme-icon-mobile'))) {
              shouldUpdate = true;
              break;
            }
            if (node.querySelector && node.querySelector('.theme-icon, .theme-icon-mobile')) {
              shouldUpdate = true;
              break;
            }
          }
        }
      }
      if (shouldUpdate) break;
    }
    if (shouldUpdate) {
      const isDark = document.documentElement.getAttribute("data-bs-theme") === "dark";
      window.LavdinTheme.updateUI(isDark ? "dark" : "light");
    }
  });
  
  observer.observe(document.body, { childList: true, subtree: true });

  window._lavdinThemeBound = true;
}

// ─── INITIALIZATION ───

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", window.LavdinTheme.init);
} else {
  window.LavdinTheme.init();
}

// CRITICAL: Re-sync UI icons and classes after an AJAX page load.
// We call init() so that LAVDIN_FORCE_DARK_THEME is re-evaluated from the updated config.
window.addEventListener("lavdin:pageLoaded", window.LavdinTheme.init);
