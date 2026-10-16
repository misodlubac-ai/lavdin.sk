/**
 * Graphics Manager
 * Handles the "Graphics Quality" toggle for performance optimization on weaker devices.
 */
class GraphicsManager {
  static STORAGE_KEY = "lavdin-graphics";

  /**
   * Initializes the graphics manager and binds to any UI toggles.
   */
  static init() {
    const currentGraphics = this.getGraphics();
    this.applyGraphics(currentGraphics);
    this.bindToggles();
  }

  /**
   * Retrieves the current graphics setting.
   * @returns {string} 'low' or 'standard'
   */
  static getGraphics() {
    return localStorage.getItem(this.STORAGE_KEY) || "standard";
  }

  /**
   * Sets a new graphics setting.
   * @param {string} level 'low' or 'standard'
   */
  static setGraphics(level) {
    if (level !== "low" && level !== "standard") return;
    localStorage.setItem(this.STORAGE_KEY, level);
    this.applyGraphics(level);
    this.updateToggles(level);
  }

  /**
   * Applies the graphics setting to the DOM.
   * @param {string} level 'low' or 'standard'
   */
  static applyGraphics(level) {
    document.documentElement.setAttribute("data-graphics", level);

    // Manage classes for older CSS that might rely on classes
    document.documentElement.classList.remove(
      "graphics-low",
      "graphics-standard",
    );
    document.documentElement.classList.add(`graphics-${level}`);

    // Optional event dispatch for other components to react
    window.dispatchEvent(
      new CustomEvent("lavdin:graphics-changed", { detail: { level } }),
    );
  }

  static bindToggles() {
    // Toggle Buttons (checkboxes or switches)
    const toggles = document.querySelectorAll(".js-graphics-toggle");
    toggles.forEach((toggle) => {
      // Set initial state
      if (toggle.type === "checkbox") {
        toggle.checked = this.getGraphics() === "standard";
      } else {
        toggle.value = this.getGraphics();
      }

      // Listen for changes
      if (!toggle.dataset.bound) {
        toggle.addEventListener("change", (e) => {
          const newLevel = e.target.checked ? "standard" : "low";
          this.setGraphics(newLevel);
        });
        toggle.dataset.bound = "true";
      }
    });

    // Dropdown Selects
    const selects = document.querySelectorAll(".js-graphics-select");
    selects.forEach((select) => {
      select.value = this.getGraphics();
      if (!select.dataset.bound) {
        select.addEventListener("change", (e) => {
          this.setGraphics(e.target.value);
        });
        select.dataset.bound = "true";
      }
    });
  }

  /**
   * Updates the UI state of all toggles when the setting changes externally.
   * @param {string} level 'low' or 'standard'
   */
  static updateToggles(level) {
    const toggles = document.querySelectorAll(".js-graphics-toggle");
    toggles.forEach((toggle) => {
      if (toggle.type === "checkbox") {
        toggle.checked = level === "standard";
      }
    });

    const selects = document.querySelectorAll(".js-graphics-select");
    selects.forEach((select) => {
      select.value = level;
    });
  }
}

// Initialize on load and pjax
function initGraphicsManager() {
  GraphicsManager.init();
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initGraphicsManager);
} else {
  initGraphicsManager();
}
window.addEventListener("lavdin:pageLoaded", initGraphicsManager);
