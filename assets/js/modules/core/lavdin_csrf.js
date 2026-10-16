/**
 * Lavdin CSRF & AJAX Setup
 * ─────────────────────────────────────────────
 * Automatically attaches CSRF tokens and XMLHttpRequest headers
 * to outgoing same-origin requests (Fetch & jQuery).
 */
(function () {
  "use strict";

  // ─── HELPER FUNCTIONS ───

  /**
   * Checks if a target URL belongs to the same origin.
   */
  const isSameOrigin = (target) => {
    try {
      const urlStr =
        target instanceof Request
          ? target.url
          : target instanceof URL
            ? target.href
            : String(target);

      // Relative URLs (starting with / or alphanumeric) are inherently same-origin
      if (!/^(https?:)?\/\//i.test(urlStr)) return true;

      // Compare origins for absolute URLs
      return (
        new URL(urlStr, window.location.href).origin === window.location.origin
      );
    } catch (err) {
      return false;
    }
  };

  const getGlobalCsrfToken = () => {
    return (
      window.LAVDIN_CSRF || window.APP_CSRF ||
      document.querySelector('meta[name="csrf-token"]')?.content ||
      ""
    );
  };

  const setGlobalCsrfToken = (token) => {
    if (!token) return;

    // Update global variables
    window.csrfToken = token;
    window.csrf_token = token;
    window.csrf = token;

    // Update meta tag if it exists in the DOM
    const metaTag = document.querySelector('meta[name="csrf-token"]');
    if (metaTag) metaTag.setAttribute("content", token);
  };

  // ─── FETCH INTERCEPTOR ───

  const originalFetch = window.fetch;

  window.fetch = async (...args) => {
    let [resource, options = {}] = args;

    if (isSameOrigin(resource)) {
      // Determine HTTP Method
      let method = "GET";
      if (resource instanceof Request) {
        method = resource.method;
      } else if (options.method) {
        method = options.method;
      }
      method = method.toUpperCase();

      const needsCsrf = ["POST", "PUT", "DELETE", "PATCH"].includes(method);
      const csrfToken = getGlobalCsrfToken();

      if (resource instanceof Request) {
        // Clone and inject headers into a Request object
        const newHeaders = new Headers(resource.headers);

        if (!newHeaders.has("X-Requested-With")) {
          newHeaders.append("X-Requested-With", "XMLHttpRequest");
        }
        if (needsCsrf && csrfToken && !newHeaders.has("X-CSRF-Token")) {
          newHeaders.append("X-CSRF-Token", csrfToken);
        }

        try {
          resource = new Request(resource, { headers: newHeaders });
        } catch (err) {
          console.warn(
            "[Fetch CSRF] Could not re-wrap Request, attempting direct header append.",
          );
          try {
            resource.headers.append("X-Requested-With", "XMLHttpRequest");
            if (needsCsrf && csrfToken)
              resource.headers.append("X-CSRF-Token", csrfToken);
          } catch (e) {} // Fail silently if headers are completely immutable
        }
      } else {
        // Standardize options.headers to a Headers object for easy manipulation
        options.headers = new Headers(options.headers || {});

        if (!options.headers.has("X-Requested-With")) {
          options.headers.append("X-Requested-With", "XMLHttpRequest");
        }
        if (needsCsrf && csrfToken && !options.headers.has("X-CSRF-Token")) {
          options.headers.append("X-CSRF-Token", csrfToken);
        }
      }
    }

    // Execute the actual network request
    const response = await originalFetch(resource, options);

    // Capture and update token if the server rotates/sends a new one back
    if (isSameOrigin(resource)) {
      try {
        const newToken = response.headers.get("X-CSRF-Token");
        if (newToken) {
          setGlobalCsrfToken(newToken);
        }
      } catch (err) {
        // Ignore header read errors (e.g., CORS restrictions on opaque responses)
      }
    }

    return response;
  };

  // ─── JQUERY AJAX INTERCEPTOR ───

  const setupJQueryAjax = () => {
    if (!window.jQuery) return false;

    window.jQuery.ajaxSetup({
      beforeSend: function (xhr, settings) {
        if (!settings.crossDomain) {
          xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

          const method = (settings.type || "GET").toUpperCase();
          if (["POST", "PUT", "DELETE", "PATCH"].includes(method)) {
            const token = getGlobalCsrfToken();
            if (token) {
              xhr.setRequestHeader("X-CSRF-Token", token);
            }
          }
        }
      },
    });
    return true;
  };

  // Run immediately if jQuery is ready, otherwise wait for DOM load
  if (!setupJQueryAjax()) {
    document.addEventListener("DOMContentLoaded", setupJQueryAjax);
  }
  window.addEventListener("lavdin:pageLoaded", setupJQueryAjax);
})();
