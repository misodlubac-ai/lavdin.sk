/**
 * Capacitor Bridge for Lavdin
 * Enables native functionality when running inside the Android/iOS app wrapper.
 */

function initCapacitorBridge() {
  // Check if we are running in a Capacitor native context
  if (window.Capacitor && window.Capacitor.isNativePlatform()) {
    console.log("[Lavdin] Native App Context Detected");

    // Add class to body to apply native CSS adjustments (e.g. no text selection)
    document.body.classList.add("is-native-app");

    // Set up lightweight haptic feedback on common interactive elements
    if (window.Capacitor.Plugins && window.Capacitor.Plugins.Haptics) {
      const bindHaptics = () => {
        const triggerHaptic = () => {
          window.Capacitor.Plugins.Haptics.impact({ style: "light" }).catch(
            (err) => console.log("Haptics err:", err),
          );
        };

        // Bind to all buttons and links
        const interactiveElements =
          document.querySelectorAll("button, .btn, a");
        interactiveElements.forEach((el) => {
          if (!el.dataset.hapticsBound) {
            el.addEventListener("click", triggerHaptic);
            el.dataset.hapticsBound = "true";
          }
        });
      };

      // Bind initially
      bindHaptics();

      if (!window._capacitorObserverBound) {
        // Re-bind occasionally or on DOM changes if using a SPA or heavy AJAX
        const observer = new MutationObserver((mutations) => {
          let shouldRebind = false;
          for (let mutation of mutations) {
            if (mutation.addedNodes.length > 0) {
              shouldRebind = true;
              break;
            }
          }
          if (shouldRebind) bindHaptics();
        });

        observer.observe(document.body, { childList: true, subtree: true });
        window._capacitorObserverBound = true;
      }
    }
  }
}

if (document.readyState === "loading") {
  window.addEventListener("DOMContentLoaded", initCapacitorBridge);
} else {
  initCapacitorBridge();
}

window.addEventListener("lavdin:pageLoaded", initCapacitorBridge);
