/**
 * LAVDIN Interactive Tutorial System v3
 * Full SPA/AJAX awareness via lavdin:pageLoaded event.
 * Supports real page interactions and cross-page persistence.
 */

const LavdinTutorial = class {
  constructor(tutorialsMap, options = {}) {
    this.tutorialsMap = tutorialsMap || {};
    this.isActive = localStorage.getItem("lavdin_tutorial_active") === "true";

    // Determine current page from URL
    this.currentTutorialName = this._getPageFromUrl();
    this.steps = this.tutorialsMap[this.currentTutorialName] || [];

    const savedName = localStorage.getItem("lavdin_tutorial_name");

    // If the page changed via full reload, or we are starting fresh on this page
    if (savedName !== this.currentTutorialName) {
      if (
        this.steps.length > 0 &&
        localStorage.getItem(
          "lavdin_tutorial_completed_" + this.currentTutorialName,
        ) !== "true"
      ) {
        this.currentStepIndex = 0;
        localStorage.setItem("lavdin_tutorial_step", "0");
        localStorage.setItem("lavdin_tutorial_name", this.currentTutorialName);
      } else {
        // No tutorial or already completed. Bypass resume.
        this.currentStepIndex = 999;
      }
    } else {
      this.currentStepIndex = parseInt(
        localStorage.getItem("lavdin_tutorial_step") || "0",
        10,
      );
    }

    this.options = {
      onComplete: options.onComplete || function () {},
      onClose: options.onClose || function () {},
      apiEndpoint: options.apiEndpoint || "/api/app/complete-tutorial",
      padding: 8,
    };

    this.elements = {
      spotlight: null,
      overlayCenter: null,
      popover: null,
      highlighted: null,
      sandboxHint: null,
    };

    this.interactionHandler = null;
    this.loopId = null;
    this.lastRect = "";

    this.handleResize = this.handleResize.bind(this);
    this._onPageLoaded = this._onPageLoaded.bind(this);

    this.init();
  }

  /**
   * Extract the PHP page name from the current URL path.
   */
  _getPageFromUrl() {
    let path = window.location.pathname;
    // Remove trailing slash
    if (path.endsWith("/")) path = path.slice(0, -1);
    const segments = path.split("/").filter(Boolean);
    const roles = ["admin", "employee", "superadmin", "user", "vendor"];
    // Role root (e.g. /admin, /vendor) = index
    if (segments.length <= 1 && roles.includes(segments[0])) return "index";
    // Role subpage (e.g. /admin/reservations) - take the last segment
    let name = segments[segments.length - 1] || "index";
    // Role root with nothing after it
    if (roles.includes(name) && segments.length <= 1) return "index";
    if (name.endsWith(".php")) name = name.replace(".php", "");
    return name;
  }

  init() {
    // 1. Remove any lingering DOM elements from previous instances
    document
      .querySelectorAll(
        ".tutorial-spotlight, .tutorial-overlay-center, .tutorial-popover",
      )
      .forEach((el) => el.remove());

    // 2. Register SPA cleanup to stop loop on navigation
    if (window.Lavdin && window.Lavdin.registerCleanup) {
      window.Lavdin.registerCleanup(() => {
        this.isActive = false;
        if (this.loopId) {
          cancelAnimationFrame(this.loopId);
          clearTimeout(this.loopId);
        }
        document
          .querySelectorAll(
            ".tutorial-spotlight, .tutorial-overlay-center, .tutorial-popover",
          )
          .forEach((el) => el.remove());
      });
    }

    // Create spotlight overlay (box-shadow cutout)
    this.elements.spotlight = document.createElement("div");
    this.elements.spotlight.className = "tutorial-spotlight";
    document.body.appendChild(this.elements.spotlight);

    // Center overlay to block clicks on highlighted non-interactive elements
    this.elements.overlayCenter = document.createElement("div");
    this.elements.overlayCenter.className = "tutorial-overlay-center";
    document.body.appendChild(this.elements.overlayCenter);

    // Popover element
    this.elements.popover = document.createElement("div");
    this.elements.popover.className = "tutorial-popover";

    this.elements.popover.innerHTML = `
            <div class="tutorial-popover-header">
                <h3 class="tutorial-popover-title"></h3>
                <button class="tutorial-popover-close"><i class="fas fa-times"></i></button>
            </div>
            <div class="tutorial-popover-body"></div>
            <div class="tutorial-popover-footer">
                <span class="tutorial-step-counter"></span>
                <div class="tutorial-actions">
                    <button class="tutorial-btn tutorial-btn-skip me-2">Ukončiť</button>
                    <button class="tutorial-btn tutorial-btn-next">Ďalej</button>
                </div>
            </div>
        `;
    document.body.appendChild(this.elements.popover);

    this.elements.popover
      .querySelector(".tutorial-btn-next")
      .addEventListener("click", () => this.next());
    this.elements.popover
      .querySelector(".tutorial-btn-skip")
      .addEventListener("click", () => this.close());
    this.elements.popover
      .querySelector(".tutorial-popover-close")
      .addEventListener("click", () => this.close());

    window.addEventListener("resize", this.handleResize);

    // Listen for AJAX page transitions
    window.addEventListener("lavdin:pageLoaded", this._onPageLoaded);

    // Auto-resume if tutorial was active from a previous page load
    if (this.isActive) {
      setTimeout(() => this.resume(), 600);
    }
  }

  /**
   * Called by the AJAX navigation system after new page content is loaded.
   * This is the KEY method that makes the tutorial content-aware on AJAX transitions.
   */
  _onPageLoaded(e) {
    this.isActive = localStorage.getItem("lavdin_tutorial_active") === "true";
    if (!this.isActive) return;

    if (!document.body.contains(this.elements.spotlight)) {
      this.init();
    }

    const newPage = this._getPageFromUrl();

    // Check if we have a pending next_tutorial transition (interactive click led here)
    const pendingTutorial = localStorage.getItem("lavdin_tutorial_name");

    if (
      pendingTutorial &&
      this.tutorialsMap[pendingTutorial] &&
      pendingTutorial === newPage
    ) {
      // We arrived at the expected page after an interactive step
      this.currentTutorialName = pendingTutorial;
      this.steps = this.tutorialsMap[pendingTutorial];
      this.currentStepIndex = parseInt(
        localStorage.getItem("lavdin_tutorial_step") || "0",
        10,
      );
    } else if (newPage !== this.currentTutorialName) {
      // User navigated to a different page (manually or via interactive step)
      this.currentTutorialName = newPage;
      localStorage.setItem("lavdin_tutorial_name", newPage);

      if (
        this.tutorialsMap[newPage] &&
        localStorage.getItem("lavdin_tutorial_completed_" + newPage) !== "true"
      ) {
        this.steps = this.tutorialsMap[newPage];
        this.currentStepIndex = 0;
        localStorage.setItem("lavdin_tutorial_step", "0");
      } else {
        // No tutorial for this page, or already completed. Just hide it but keep isActive true.
        this.elements.spotlight.classList.remove("active");
        this.elements.overlayCenter.classList.remove("active");
        this.elements.popover.classList.remove("active");
        this.cleanupCurrentStep();
        return;
      }
    }

    // Clean up old step references (DOM elements were replaced by AJAX)
    this.cleanupCurrentStep();
    this.lastRect = "";

    // Small delay to let the new DOM settle after AJAX swap
    setTimeout(() => {
      if (this.isActive) {
        this.showStep(this.currentStepIndex);
      }
    }, 400);
  }

  handleResize() {
    if (this.isActive && this.elements.highlighted) {
      this.lastRect = ""; // Force recalculation
    }
  }

  startTrackingLoop() {
    if (this.loopId) return;

    const loop = () => {
      if (!this.isActive) {
        this.loopId = null;
        return;
      }

      if (!this.elements.popover.classList.contains("active")) {
        // Just poll slowly to wait for a page load or state change where popover becomes active
        this.loopId = setTimeout(() => requestAnimationFrame(loop), 500);
        return;
      }

      if (this.elements.highlighted) {
        const rect = this.elements.highlighted.getBoundingClientRect();
        const rectStr = `${rect.top},${rect.left},${rect.width},${rect.height}`;

        if (rectStr !== this.lastRect) {
          this.lastRect = rectStr;
          this.updateOverlay(
            this.elements.highlighted,
            this.steps[this.currentStepIndex],
          );
          this.positionPopover(
            this.elements.highlighted,
            this.steps[this.currentStepIndex]?.placement || "bottom",
          );
        }
      }

      this.loopId = requestAnimationFrame(loop);
    };

    this.loopId = requestAnimationFrame(loop);
  }

  start() {
    if (this.isActive) return; // Already running, don't double-fire
    if (Object.keys(this.tutorialsMap).length === 0) return;

    // Re-initialize DOM elements if they were removed by SPA navigation
    if (!document.body.contains(this.elements.spotlight)) {
      this.init();
    }

    // Clear all completed flags to restart the tour across all pages
    const keysToRemove = [];
    for (let i = 0; i < localStorage.length; i++) {
      const key = localStorage.key(i);
      if (key && key.startsWith("lavdin_tutorial_completed_")) {
        keysToRemove.push(key);
      }
    }
    keysToRemove.forEach((key) => localStorage.removeItem(key));

    // Always start from the current page
    this.currentTutorialName = this._getPageFromUrl();
    this.steps = this.tutorialsMap[this.currentTutorialName] || [];

    if (this.steps.length === 0) {
      // No tutorial for current page, try index as fallback
      this.currentTutorialName = "index";
      this.steps = this.tutorialsMap["index"] || [];
      if (this.steps.length === 0) return;
    }

    this.isActive = true;
    this.currentStepIndex = 0;
    localStorage.setItem("lavdin_tutorial_active", "true");
    localStorage.setItem("lavdin_tutorial_step", "0");
    localStorage.setItem("lavdin_tutorial_name", this.currentTutorialName);

    this.elements.spotlight.classList.add("active");
    this.showStep(this.currentStepIndex);
    this.startTrackingLoop();
  }

  resume() {
    if (this.currentStepIndex >= this.steps.length) {
      this.complete();
      return;
    }
    this.elements.spotlight.classList.add("active");
    this.showStep(this.currentStepIndex);
    this.startTrackingLoop();
  }

  updateOverlay(targetElement, step) {
    if (!targetElement) {
      // No target - full-screen overlay (center popover)
      this.elements.spotlight.style.cssText = "display: none;";
      this.elements.overlayCenter.style.cssText =
        "position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(10, 15, 25, 0.85); pointer-events: auto;";
      this.elements.overlayCenter.classList.add("active");
      return;
    }

    const rect = targetElement.getBoundingClientRect();
    const p = this.options.padding;

    const top = rect.top - p;
    const left = rect.left - p;
    const width = rect.width + p * 2;
    const height = rect.height + p * 2;

    this.elements.spotlight.style.cssText = `display: block; top: ${top}px; left: ${left}px; width: ${width}px; height: ${height}px; border-radius: 8px; box-shadow: 0 0 0 9999px rgba(10, 15, 25, 0.85); opacity: 1; transition: all 0.3s ease; z-index: 9998; position: fixed; pointer-events: none;`;

    if (!step.interactive) {
      this.elements.overlayCenter.style.cssText = `top: ${top}px; left: ${left}px; width: ${width}px; height: ${height}px;`;
      this.elements.overlayCenter.classList.add("active");
    } else {
      this.elements.overlayCenter.classList.remove("active");
    }
  }

  showStep(index) {
    this.cleanupCurrentStep();

    if (index >= this.steps.length) {
      this.complete();
      return;
    }

    this.elements.spotlight.classList.add("active");

    const step = this.steps[index];
    this.lastRect = "";

    const targetElement = step.element
      ? document.querySelector(step.element)
      : null;

    // Skip optional steps if element is not found OR not visible (hidden by wizard, display:none, etc.)
    if (step.element && step.optional) {
      if (!targetElement) {
        this.currentStepIndex++;
        localStorage.setItem("lavdin_tutorial_step", this.currentStepIndex);
        this.showStep(this.currentStepIndex);
        return;
      }
      const rect = targetElement.getBoundingClientRect();
      if (rect.width === 0 && rect.height === 0) {
        this.currentStepIndex++;
        localStorage.setItem("lavdin_tutorial_step", this.currentStepIndex);
        this.showStep(this.currentStepIndex);
        return;
      }
    }

    // Calculate visible step count (excluding optional hidden/missing ones)
    let visibleCount = 0;
    let visibleIndex = 0;
    for (let i = 0; i < this.steps.length; i++) {
      const s = this.steps[i];
      let isVisible = true;
      if (s.element && s.optional) {
        const el = document.querySelector(s.element);
        if (!el) {
          isVisible = false;
        } else {
          const r = el.getBoundingClientRect();
          if (r.width === 0 && r.height === 0) isVisible = false;
        }
      }
      if (isVisible) {
        if (i < index) visibleIndex++;
        visibleCount++;
      }
    }

    this.elements.popover.querySelector(".tutorial-popover-title").innerHTML =
      step.title;
    this.elements.popover.querySelector(".tutorial-popover-body").innerHTML =
      step.content;
    this.elements.popover.querySelector(".tutorial-step-counter").innerText =
      `${visibleIndex + 1} / ${visibleCount}`;

    const nextBtn = this.elements.popover.querySelector(".tutorial-btn-next");
    nextBtn.innerText = index === this.steps.length - 1 ? "Dokončiť" : "Ďalej";

    if (targetElement) {
      this.elements.highlighted = targetElement;
      targetElement.scrollIntoView({ behavior: "smooth", block: "center" });

      this.updateOverlay(targetElement, step);
      this.positionPopover(targetElement, step.placement || "bottom");

      if (step.interactive) {
        nextBtn.style.display = "none";
        targetElement.classList.add("tutorial-sandbox-pulse");

        this.elements.sandboxHint = document.createElement("div");
        this.elements.sandboxHint.className = "tutorial-sandbox-hint";
        this.elements.sandboxHint.innerText =
          step.interactiveHint || "Kliknite sem pre pokračovanie";
        targetElement.appendChild(this.elements.sandboxHint);

        this.interactionHandler = (e) => {
          if (step.next_tutorial) {
            // Set up for the next page - _onPageLoaded will pick this up
            this.currentTutorialName = step.next_tutorial;
            this.currentStepIndex = 0;
            localStorage.setItem("lavdin_tutorial_name", step.next_tutorial);
            localStorage.setItem("lavdin_tutorial_step", "0");
            // Don't call showStep here - _onPageLoaded will handle it after AJAX load
          } else {
            this.currentStepIndex++;
            localStorage.setItem("lavdin_tutorial_step", this.currentStepIndex);
            setTimeout(() => {
              if (this.isActive) {
                this.showStep(this.currentStepIndex);
              }
            }, 400);
          }
        };

        targetElement.addEventListener("click", this.interactionHandler, true);

        if (targetElement.tagName === "FORM") {
          targetElement.addEventListener(
            "submit",
            this.interactionHandler,
            true,
          );
        } else if (
          targetElement.tagName === "INPUT" ||
          targetElement.tagName === "SELECT"
        ) {
          targetElement.addEventListener(
            "change",
            this.interactionHandler,
            true,
          );
        }
      } else {
        nextBtn.style.display = "inline-block";
      }
    } else {
      // No target element - center the popover
      this.updateOverlay(null, step);
      this.elements.popover.style.top = "50%";
      this.elements.popover.style.left = "50%";
      this.elements.popover.style.transform = "translate(-50%, -50%)";
      nextBtn.style.display = "inline-block";
    }

    setTimeout(() => {
      this.elements.popover.classList.add("active");
    }, 100);
  }

  positionPopover(target, placement) {
    if (!target) return;
    const rect = target.getBoundingClientRect();
    const popoverRect = this.elements.popover.getBoundingClientRect();
    const padding = this.options.padding + 15;

    let top, left;

    switch (placement) {
      case "top":
        top = rect.top - popoverRect.height - padding;
        left = rect.left + rect.width / 2 - popoverRect.width / 2;
        break;
      case "bottom":
        top = rect.bottom + padding;
        left = rect.left + rect.width / 2 - popoverRect.width / 2;
        break;
      case "left":
        top = rect.top + rect.height / 2 - popoverRect.height / 2;
        left = rect.left - popoverRect.width - padding;
        break;
      case "right":
        top = rect.top + rect.height / 2 - popoverRect.height / 2;
        left = rect.right + padding;
        break;
    }

    top = Math.max(
      10,
      Math.min(top, window.innerHeight - popoverRect.height - 10),
    );
    left = Math.max(
      10,
      Math.min(left, window.innerWidth - popoverRect.width - 10),
    );

    this.elements.popover.style.top = `${top}px`;
    this.elements.popover.style.left = `${left}px`;
    this.elements.popover.style.transform = "none";
  }

  next() {
    if (
      this.steps[this.currentStepIndex] &&
      this.steps[this.currentStepIndex].onNext
    ) {
      this.steps[this.currentStepIndex].onNext();
    }
    this.currentStepIndex++;
    localStorage.setItem("lavdin_tutorial_step", this.currentStepIndex);
    this.elements.popover.classList.remove("active");

    // Skip forward past any steps whose target element doesn't exist on the page
    while (this.currentStepIndex < this.steps.length) {
      const nextStep = this.steps[this.currentStepIndex];
      if (nextStep.element) {
        const el = document.querySelector(nextStep.element);
        if (
          !el ||
          (el.getBoundingClientRect().width === 0 &&
            el.getBoundingClientRect().height === 0)
        ) {
          // Element missing or hidden — skip this step
          this.currentStepIndex++;
          localStorage.setItem("lavdin_tutorial_step", this.currentStepIndex);
          continue;
        }
      }
      break;
    }

    setTimeout(() => this.showStep(this.currentStepIndex), 300);
  }

  cleanupCurrentStep() {
    if (this.elements.highlighted) {
      this.elements.highlighted.classList.remove("tutorial-sandbox-pulse");

      if (this.interactionHandler) {
        this.elements.highlighted.removeEventListener(
          "click",
          this.interactionHandler,
          true,
        );
        this.elements.highlighted.removeEventListener(
          "submit",
          this.interactionHandler,
          true,
        );
        this.elements.highlighted.removeEventListener(
          "change",
          this.interactionHandler,
          true,
        );
        this.interactionHandler = null;
      }
      this.elements.highlighted = null;
    }
    if (this.elements.sandboxHint) {
      this.elements.sandboxHint.remove();
      this.elements.sandboxHint = null;
    }
  }

  close() {
    this.isActive = false;
    localStorage.removeItem("lavdin_tutorial_active");
    localStorage.removeItem("lavdin_tutorial_step");
    localStorage.removeItem("lavdin_tutorial_name");

    // Immediately clear inline styles to ensure overlays don't block the page
    this.elements.spotlight.classList.remove("active");
    this.elements.spotlight.style.cssText = "";
    this.elements.overlayCenter.classList.remove("active");
    this.elements.overlayCenter.style.cssText = "";
    this.elements.popover.classList.remove("active");
    this.elements.popover.style.cssText = "";

    this.cleanupCurrentStep();
    this.options.onClose();
    this.markCompletedInDatabase();
  }

  complete() {
    // Keep isActive true so the tour continues on next pages!
    // this.isActive = false;
    // localStorage.removeItem("lavdin_tutorial_active");
    localStorage.removeItem("lavdin_tutorial_step");
    localStorage.removeItem("lavdin_tutorial_name");

    // Mark this specific page as completed
    const currentPage = this._getPageFromUrl();
    localStorage.setItem("lavdin_tutorial_completed_" + currentPage, "true");

    this.elements.spotlight.classList.remove("active");
    this.elements.overlayCenter.classList.remove("active");
    this.elements.popover.classList.remove("active");

    // Because isActive is intentionally NOT set to false across pages (for multi-page tours),
    // we clear inline styles unconditionally on complete, since the current page tour is over.
    setTimeout(() => {
      this.elements.spotlight.style.cssText = "";
      this.elements.overlayCenter.style.cssText = "";
      this.elements.popover.style.cssText = "";
    }, 350);

    this.cleanupCurrentStep();
    this.options.onComplete();
    this.markCompletedInDatabase();

    // If it's a final step that explicitly says "End of all tours", we could close() here, but for now just mark page complete.
  }

  markCompletedInDatabase() {
    const csrfToken =
      document.querySelector('meta[name="csrf-token"]')?.content ||
      "" ||
      document.querySelector('meta[name="csrf-token"]')?.content ||
      "";
    fetch(this.options.apiEndpoint, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": csrfToken,
        "X-Requested-With": "XMLHttpRequest",
      },
      credentials: "same-origin",
      body: JSON.stringify({ tutorial_completed: 1 }),
    }).catch((err) =>
      console.error("Failed to mark tutorial as complete:", err),
    );
  }
};
