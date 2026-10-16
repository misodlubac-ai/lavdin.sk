/**
 * Lavdin AJAX Navigation Engine v2
 * ─────────────────────────────────────────────
 * Handles SPA-style page transitions with skeleton loaders.
 * Clean opacity + translateY transitions only — no blur, no scale.
 */
(function () {
  "use strict";

  const AJAX_HEADER = "X-Lavdin-Ajax";
  const MAIN_SELECTOR = "main";
  const LOADER_SELECTOR = "#lavdin-booter";
  const IGNORED_EXTENSIONS = /\.(pdf|jpg|png|zip|doc|docx)$/i;

  window.Lavdin = window.Lavdin || {};
  window.Lavdin.cleanupRegistry = new Set();
  window.Lavdin.registerCleanup = function (fn) {
    if (typeof fn === "function") {
      window.Lavdin.cleanupRegistry.add(fn);
    }
  };

  let activeRequest = null;
  let loaderTimeout = null;

  async function executeScripts(container, newNonce) {
    const scriptWithNonce = document.querySelector("script[nonce]");
    const globalNonce =
      window.LAVDIN_NONCE ||
      (scriptWithNonce ? scriptWithNonce.nonce : "") ||
      (typeof APP_NONCE !== "undefined" ? APP_NONCE : "");

    const scripts = Array.from(
      container.querySelectorAll("lavdin-script, script"),
    );
    const promises = [];
    const inlineScripts = [];

    // 1. Process and load all external scripts
    scripts.forEach((oldScript) => {
      const src = oldScript.getAttribute("src");
      if (!src) {
        inlineScripts.push(oldScript);
        return;
      }

      const urlObj = new URL(src, window.location.origin);
      const basePath = urlObj.pathname;
      const coreList = (window.LAVDIN && window.LAVDIN.bundled_scripts) 
        ? window.LAVDIN.bundled_scripts 
        : [
            "bootstrap",
            "unified",
            "lavdin_csrf",
            "lavdin_ui_core",
            "lavdin_theme",
            "lavdin_auth",
            "lavdin_social",
            "lavdin_reviews",
            "lavdin_transitions",
            "lavdin_global_events",
            "jquery",
            "lavdin_ajax",
            "lavdin_skeletons",
            "lavdin_chat_engine",
            "lavdin_chat_notifications",
            "lavdin_analytics",
            "layout_init",
            "admin_sessions",
            "lavdin_login_confirmation",
            "security_alerts",
            "admin_chat"
          ];
      const isCore = coreList.some((core) => {
        const scriptName = basePath.split('/').pop().toLowerCase();
        return scriptName === `${core.toLowerCase()}.js` || scriptName === `${core.toLowerCase()}.min.js`;
      });

      if (!window._lavdinLoadedScripts) {
        window._lavdinLoadedScripts = new Set();
        document.querySelectorAll("script[src]").forEach((s) => {
          if (s.src) {
            try {
              const sUrl = new URL(s.src, window.location.origin);
              window._lavdinLoadedScripts.add(sUrl.pathname);
            } catch (e) {}
          }
        });
      }

      const allLoaded = document.querySelectorAll(`script[src*="${basePath}"]`);
      const isAlreadyActive =
        window._lavdinLoadedScripts.has(basePath) ||
        Array.from(allLoaded).some((s) => s !== oldScript);

      if (isCore || isAlreadyActive) {
        if (oldScript.parentNode) oldScript.parentNode.removeChild(oldScript);
        return;
      }
      window._lavdinLoadedScripts.add(basePath);

      const newScript = document.createElement("script");
      Array.from(oldScript.attributes).forEach((attr) => {
        if (attr.name.toLowerCase() !== "nonce") {
          newScript.setAttribute(attr.name, attr.value);
        }
      });

      if (globalNonce) {
        const scriptNonce = oldScript.getAttribute("data-nonce") || oldScript.nonce || oldScript.getAttribute("nonce");
        if (newNonce && scriptNonce !== newNonce) {
          console.warn(
            "[AJAX] Blocked script due to nonce mismatch (XSS attempt?)",
            oldScript,
          );
          return;
        }
        newScript.nonce = globalNonce;
        newScript.setAttribute("nonce", globalNonce);
      }

      newScript.src = src;
      newScript.async = false;

      promises.push(
        new Promise((resolve) => {
          newScript.onload = resolve;
          newScript.onerror = resolve;
        }),
      );

      document.head.appendChild(newScript);
      if (oldScript.parentNode) oldScript.parentNode.removeChild(oldScript);
    });

    // 2. Wait for all external scripts to finish downloading and executing
    await Promise.all(promises);

    // 3. Process all inline scripts sequentially
    inlineScripts.forEach((oldScript) => {
      const newScript = document.createElement("script");
      Array.from(oldScript.attributes).forEach((attr) => {
        if (attr.name.toLowerCase() !== "nonce") {
          newScript.setAttribute(attr.name, attr.value);
        }
      });

      if (globalNonce) {
        const scriptNonce = oldScript.getAttribute("data-nonce") || oldScript.nonce || oldScript.getAttribute("nonce");
        if (newNonce && scriptNonce !== newNonce) {
          console.warn(
            "[AJAX] Blocked inline script due to nonce mismatch",
            oldScript,
          );
          return;
        }
        newScript.nonce = globalNonce;
        newScript.setAttribute("nonce", globalNonce);
      }

      const inlineCode = oldScript.textContent || oldScript.innerHTML;
      newScript.textContent = inlineCode;
      if (oldScript.parentNode) {
        oldScript.parentNode.replaceChild(newScript, oldScript);
      } else {
        container.appendChild(newScript);
      }
    });

    return true;
  }
  async function manageHeadElements(tempDiv, url) {
    const bodyClassesContainer = tempDiv.querySelector("#ajax-body-classes");
    const headerClassesMarker = tempDiv.querySelector("#ajax-header-classes");
    const mainSyncMarker = tempDiv.querySelector("#ajax-main-sync");

    const oldInjected = Array.from(
      document.querySelectorAll("[data-ajax-injected]"),
    );
    const newElements = Array.from(
      tempDiv.querySelectorAll("link, style, script[src]"),
    );
    const toKeep = [];
    const promises = [];
    const existingStylesMap = new Map();
    document.querySelectorAll("style").forEach((style) => {
      existingStylesMap.set(style.textContent.trim(), style);
    });

    newElements.forEach((el) => {
      if (el.tagName === "SCRIPT") {
        const src = el.getAttribute("src");
        if (src) {
          if (!window._lavdinLoadedScripts) {
            window._lavdinLoadedScripts = new Set();
            document.querySelectorAll("script[src]").forEach((s) => {
              if (s.src) {
                try {
                  const sUrl = new URL(s.src, window.location.origin);
                  window._lavdinLoadedScripts.add(sUrl.pathname);
                } catch (e) {}
              }
            });
          }

          const urlObj = new URL(src, window.location.origin);
          const basePath = urlObj.pathname;

          if (basePath.includes("bundle_")) {
            const filenameMatch = basePath.match(
              /(bundle_[a-z_]+_)[a-f0-9]{32}_/,
            );
            if (filenameMatch) {
              const bundlePrefix = filenameMatch[1];
              const currentBundle = document.querySelector(
                `script[src*='${bundlePrefix}']`,
              );
              const currentBundlePath = currentBundle
                ? new URL(currentBundle.src, window.location.origin).pathname
                : "";
              if (currentBundlePath === basePath) return;
              if (currentBundle) {
                console.warn(
                  "[AJAX] Bundle hash changed (" +
                    bundlePrefix +
                    "). Forcing full reload.",
                );
                throw new Error("ForceReloadBundleChanged");
              }
            }
          } else {
            const coreList = (window.LAVDIN && window.LAVDIN.bundled_scripts) 
              ? window.LAVDIN.bundled_scripts 
              : [
                  "bootstrap",
                  "unified",
                  "lavdin_csrf",
                  "lavdin_ui_core",
                  "lavdin_theme",
                  "lavdin_auth",
                  "lavdin_social",
                  "lavdin_reviews",
                  "lavdin_transitions",
                  "lavdin_global_events",
                  "jquery",
                  "lavdin_ajax",
                  "lavdin_skeletons",
                  "lavdin_chat_engine",
                  "lavdin_chat_notifications",
                  "lavdin_analytics",
                  "layout_init",
                  "admin_sessions",
                  "lavdin_login_confirmation",
                  "security_alerts",
                  "admin_chat"
                ];
            const isCore = coreList.some((core) => {
              const scriptName = basePath.split('/').pop().toLowerCase();
              return scriptName === `${core.toLowerCase()}.js` || scriptName === `${core.toLowerCase()}.min.js`;
            });
            if (isCore) return;
          }

          if (!window._lavdinLoadedScripts.has(basePath)) {
            window._lavdinLoadedScripts.add(basePath);
            const newScript = document.createElement("script");
            Array.from(el.attributes).forEach((attr) => {
              if (attr.name !== "nonce")
                newScript.setAttribute(attr.name, attr.value);
            });
            const scriptWithNonce = document.querySelector("script[nonce]");
            const globalNonce =
              window.LAVDIN_NONCE ||
              (scriptWithNonce ? scriptWithNonce.nonce : "") ||
              (typeof APP_NONCE !== "undefined" ? APP_NONCE : "");
            if (globalNonce) {
              newScript.nonce = globalNonce;
              newScript.setAttribute("nonce", globalNonce);
            }

            newScript.async = false;
            newScript.setAttribute("data-ajax-injected", "true");
            document.head.appendChild(newScript);

            promises.push(
              new Promise((resolve) => {
                newScript.onload = resolve;
                newScript.onerror = resolve;
              }),
            );
          }
        }
        return;
      }

      if (el.tagName === "LINK" && el.getAttribute("href")) {
        const href = el.getAttribute("href");
        const rel = el.getAttribute("rel") || "";
        const existing = document.querySelector(
          `link[href="${href}"][rel="${rel}"]`,
        );
        if (existing) {
          if (existing.hasAttribute("data-ajax-injected"))
            toKeep.push(existing);
          return;
        }
      }

      if (el.tagName === "STYLE") {
        const newContent = el.textContent.trim();
        const existing = existingStylesMap.get(newContent);

        if (existing) {
          if (existing.hasAttribute("data-ajax-injected"))
            toKeep.push(existing);
          return;
        }
        existingStylesMap.set(newContent, el);
      }

      el.setAttribute("data-ajax-injected", "true");
      document.head.appendChild(el);

      if (el.tagName === "LINK" && el.rel === "stylesheet") {
        promises.push(
          new Promise((resolve) => {
            el.onload = () => {
              if (el.media === "print") el.media = "all";
              resolve();
            };
            el.onerror = () => {
              if (el.media === "print") el.media = "all";
              resolve();
            };
          }),
        );
      }
    });

    await Promise.all(promises);

    // ─── DYNAMIC BODY CLASS SYNC ───
    if (bodyClassesContainer) {
      const newClasses = bodyClassesContainer
        .getAttribute("data-classes")
        .split(" ")
        .filter((c) => c.trim());
      const currentClasses = Array.from(document.body.classList);

      // Protect baseline functional classes that shouldn't be touched by navigation
      const protectedClasses = [
        "js-enabled",
        "modal-open",
        "system-booting",
        "sidebar-collapsed",
        "connection-established",
        "session-secured",
        "dark-theme",
        "light-theme"
      ];

      // Remove any class that isn't in the incoming response
      currentClasses.forEach((cls) => {
        if (!newClasses.includes(cls) && !protectedClasses.includes(cls)) {
          document.body.classList.remove(cls);
        }
      });

      // Add all incoming classes except protected ones
      newClasses.forEach((cls) => {
        if (!protectedClasses.includes(cls)) {
          document.body.classList.add(cls);
        }
      });
      bodyClassesContainer.remove();
    }

    // ─── DYNAMIC HEADER CLASS & DOM SYNC ───
    const headerElement = document.getElementById("header");
    const navbarSyncMarker = tempDiv.querySelector("#ajax-navbar-sync");
    const newHeader = navbarSyncMarker
      ? navbarSyncMarker.querySelector("#header")
      : null;

    if (headerElement && newHeader) {
      // Preserve real-time notification badges before replacing HTML
      const badges = [
        ".unread-count-badge",
        ".res-unread-count-badge",
        ".support-unread-badge",
        ".global-notifications-badge",
      ];
      const badgeData = [];
      badges.forEach((selector) => {
        const oldBadge = headerElement.querySelector(selector);
        if (oldBadge) {
          badgeData.push({
            selector,
            text: oldBadge.textContent,
            display: oldBadge.style.display,
          });
        }
      });

      // Full DOM replacement for header to fix missing elements (hamburger menu, buttons) on cross-layout navigation
      headerElement.innerHTML = newHeader.innerHTML;
      headerElement.className = newHeader.className;

      // Restore badges
      badgeData.forEach((data) => {
        const newBadge = headerElement.querySelector(data.selector);
        if (newBadge) {
          newBadge.textContent = data.text;
          newBadge.style.display = data.display;
        }
      });
    } else if (headerElement && headerClassesMarker) {
      const newHeaderClasses = headerClassesMarker
        .getAttribute("data-classes")
        .split(" ")
        .filter((c) => c.trim());
      const currentHeaderClasses = Array.from(headerElement.classList);
      currentHeaderClasses.forEach((cls) => {
        if (!newHeaderClasses.includes(cls)) {
          headerElement.classList.remove(cls);
        }
      });
      newHeaderClasses.forEach((cls) => headerElement.classList.add(cls));
    }

    if (headerClassesMarker) headerClassesMarker.remove();
    if (navbarSyncMarker) navbarSyncMarker.remove();

    // ─── DYNAMIC CONFIG SYNC ───
    const newGlobalConfig = tempDiv.querySelector('#lavdinGlobalConfig');
    const oldGlobalConfig = document.getElementById('lavdinGlobalConfig');
    if (newGlobalConfig && oldGlobalConfig) {
      Array.from(newGlobalConfig.attributes).forEach(attr => {
        oldGlobalConfig.setAttribute(attr.name, attr.value);
      });
      // Also sync textContent in case it holds JSON in the future
      oldGlobalConfig.textContent = newGlobalConfig.textContent;
    }

    // ─── DYNAMIC MAIN SYNC ───
    const mainContent = document.querySelector(MAIN_SELECTOR);
    if (mainSyncMarker && mainContent) {
      let newClasses = (mainSyncMarker.getAttribute("data-classes") || "")
        .split(" ")
        .filter((c) => c.trim());
      const newStyles = mainSyncMarker.getAttribute("data-styles") || "";
      const animClasses = [
        "dash-fade-in",
        "animate-fade-in",
        "animate-fade-up",
        "fade-in-up",
      ];

      // Failsafe for katalog and Booking pages
      if (url.includes("/katalog") || url.includes("/booking")) {
        newClasses = newClasses.filter((c) => c !== "main-content-default");
        if (!newClasses.includes("main-content"))
          newClasses.push("main-content");
      }

      const currentMainClasses = Array.from(mainContent.classList);
      currentMainClasses.forEach((cls) => {
        if (!newClasses.includes(cls) && !animClasses.includes(cls)) {
          mainContent.classList.remove(cls);
        }
      });
      newClasses.forEach((cls) => {
        if (cls && !animClasses.includes(cls)) mainContent.classList.add(cls);
      });

      const currentOpacity = mainContent.style.opacity;
      const currentAnimation = mainContent.style.animation;
      const currentTransform = mainContent.style.transform;

      mainContent.setAttribute("style", newStyles);

      // CRITICAL FIX: Prevent width/margin transitions from firing while DOM is being swapped
      mainContent.style.transition = "none";

      if (currentOpacity !== "") mainContent.style.opacity = currentOpacity;
      if (currentAnimation !== "")
        mainContent.style.animation = currentAnimation;
      if (currentTransform !== "")
        mainContent.style.transform = currentTransform;

      mainSyncMarker.remove();
    }

    oldInjected.forEach((el) => {
      if (!toKeep.includes(el)) el.remove();
    });
  }

  function updateActiveLinks(url) {
    try {
      const urlObj = new URL(url, window.location.origin);
      const fullPath = urlObj.pathname + urlObj.search;

      document
        .querySelectorAll(
          "#sidebar .nav-link, #sidebar .dashboard-sidebar-brand",
        )
        .forEach((link) => {
          const linkUrl = new URL(link.href, window.location.origin);
          const linkFullPath = linkUrl.pathname + linkUrl.search;

          if (fullPath === linkFullPath) {
            link.classList.add("active");
            const accordion = link.closest(".sidebar-accordion");
            if (accordion) accordion.classList.add("active");
          } else {
            link.classList.remove("active");
          }
        });
    } catch (e) {
      console.warn("Sidebar sync failed", e);
    }
  }

  function getSkeletonType(urlObj) {
    const path = urlObj.pathname;
    if (
      path === "/katalog" ||
      path === "/katalog/" ||
      path.startsWith("/katalog?")
    )
      return "katalog";
    if (path.includes("/booking") || urlObj.hostname.startsWith("booking."))
      return "booking";
    return null;
  }

  function showSkeleton(mainContent, skeletonType) {
    if (!mainContent || typeof window.LavdinSkeletons === "undefined")
      return false;

    window.scrollTo({ top: 0, behavior: "auto" });
    document.documentElement.scrollTop = 0;
    document.body.scrollTop = 0;
    document
      .querySelectorAll(
        ".main-content, .main-content-no-padding-top, .chat-page-main, .dashboard-main, .tenant-page",
      )
      .forEach((el) => (el.scrollTop = 0));

    // Force header out of transparent state immediately to prevent invisibility over white skeletons
    document.body.classList.remove("is-landing-page");

    mainContent.innerHTML = "";
    mainContent.style.transition = "none";
    mainContent.style.opacity = "1";
    mainContent.style.transform = "none";

    try {
      if (skeletonType === "katalog") {
        window.LavdinSkeletons.renderkatalogSkeleton(
          null,
          null,
          mainContent,
          null,
        );
      } else if (skeletonType === "booking") {
        window.LavdinSkeletons.renderBookingSkeleton(mainContent);
      }
    } catch (e) {
      console.error("[AJAX] Error rendering skeleton:", e);
    }

    mainContent.style.animation = "none";
    void mainContent.offsetHeight;
    mainContent.style.animation =
      "fadeSlideUp 0.3s cubic-bezier(0.25, 1, 0.5, 1) forwards";

    return true;
  }

  function fadeOutContent(mainContent) {
    if (!mainContent) return;
    if (mainContent._lavdinCleanup) {
      mainContent.removeEventListener(
        "animationend",
        mainContent._lavdinCleanup,
      );
      mainContent._lavdinCleanup = null;
    }
    mainContent.style.transition =
      "opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1), transform 0.2s cubic-bezier(0.4, 0, 0.2, 1)";
    mainContent.style.animation = "none";
    void mainContent.offsetHeight;
    mainContent.style.opacity = "0";
    mainContent.style.transform = "translateY(4px)";
  }

  function fadeInContent(mainContent, skipAnimation) {
    if (!mainContent) return;

    const animClasses = [
      "dash-fade-in",
      "animate-fade-in",
      "animate-fade-up",
      "fade-in-up",
    ];
    mainContent.classList.remove(...animClasses);
    mainContent.style.transition = "none";

    if (mainContent._lavdinCleanup) {
      mainContent.removeEventListener(
        "animationend",
        mainContent._lavdinCleanup,
      );
      mainContent._lavdinCleanup = null;
    }

    if (skipAnimation) {
      mainContent.style.opacity = "";
      mainContent.style.transform = "";
      mainContent.style.animation = "";
      mainContent.style.transition = "";
      return;
    }

    mainContent.style.animation = "none";

    mainContent._lavdinCleanup = function cleanup(e) {
      if (e && e.target !== mainContent) return;
      mainContent.removeEventListener("animationend", cleanup);
      mainContent.style.animation = "";
      mainContent.style.transform = "";
      mainContent.style.opacity = "";
      mainContent.style.transition = "";
      if (mainContent._lavdinCleanup === cleanup)
        mainContent._lavdinCleanup = null;
    };

    mainContent.addEventListener("animationend", mainContent._lavdinCleanup);
    void mainContent.offsetHeight;
    mainContent.style.animation =
      "fadeSlideUp 0.3s cubic-bezier(0.25, 1, 0.5, 1) forwards";
  }

  async function loadPage(url, pushState = true) {
    if (activeRequest) activeRequest.abort();
    if (loaderTimeout) {
      clearTimeout(loaderTimeout);
      loaderTimeout = null;
    }

    const targetUrlObj = new URL(url, window.location.origin);
    const loader = document.querySelector(LOADER_SELECTOR);
    let mainContent = document.querySelector(MAIN_SELECTOR);
    const skeletonType = getSkeletonType(targetUrlObj);
    let skeletonShown = false;

    window.dispatchEvent(
      new CustomEvent("lavdin:pageLoading", {
        detail: { url: targetUrlObj.href },
      }),
    );

    if (pushState) {
      history.pushState({ url: targetUrlObj.href }, "", targetUrlObj.href);
      window._lastAjaxUrl = targetUrlObj.href;
    }

    document.body.style.overflowAnchor = "none";
    if (mainContent) {
      mainContent.style.minHeight = mainContent.offsetHeight + "px";
    }

    fadeOutContent(mainContent);

    if (typeof Chart !== "undefined" && typeof Chart.getChart === "function") {
      document.querySelectorAll("canvas").forEach((canvas) => {
        try {
          const chart = chart.getChart(canvas);
          if (chart) chart.destroy();
        } catch (e) {}
        // iOS Safari canvas memory limit hack: Force immediate deallocation
        canvas.width = 0;
        canvas.height = 0;
      });
    }

    if (skeletonType) {
      loaderTimeout = setTimeout(() => {
        skeletonShown = true;
        showSkeleton(mainContent, skeletonType);
      }, 300);
    } else {
      loaderTimeout = setTimeout(() => {
        if (loader) loader.classList.add("active");
      }, 300);
    }

    const controller = new AbortController();
    activeRequest = controller;
    let isGracefulReload = false;

    try {
      const targetUrl = new URL(url, window.location.origin);
      if (targetUrl.protocol !== window.location.protocol) {
        console.warn("[AJAX] Protocol mismatch, falling back to full load");
        window.location.href = url;
        return;
      }

      let html, responseUrl, responseNonce;
      const urlStr = targetUrl.toString();

      if (prefetchMap.has(urlStr)) {
        const cached = prefetchMap.get(urlStr);
        try {
          const result = await cached.promise;
          html = result.html;
          responseUrl = result.url;
          responseNonce = result.nonce;
          prefetchMap.delete(urlStr);
        } catch (e) {
          prefetchMap.delete(urlStr);
        }
      }

      if (!html) {
        const fetchPromise = fetch(urlStr, {
          method: "GET",
          headers: {
            [AJAX_HEADER]: "true",
            "Cache-Control": "no-cache, no-store, must-revalidate",
            Pragma: "no-cache",
            Expires: "0",
          },
          credentials: "include",
          cache: "no-store",
          signal: controller.signal,
        });

        const response = await fetchPromise;
        if (activeRequest !== controller)
          throw new DOMException("Aborted", "AbortError");

        if (new URL(response.url).origin !== window.location.origin) {
          console.warn(
            "[AJAX] Cross-origin response detected, falling back to full load",
          );
          window.location.href = response.url;
          return;
        }

        if (!response.ok) {
          console.warn(
            `[AJAX] Server returned ${response.status}, falling back to full load`,
          );
          window.location.href = url;
          return;
        }

        responseNonce = response.headers.get("X-Lavdin-Nonce");
        html = await response.text();
        responseUrl = response.url;
      }
      if (activeRequest !== controller)
        throw new DOMException("Aborted", "AbortError");

      if (loaderTimeout) {
        clearTimeout(loaderTimeout);
        loaderTimeout = null;
      }

      // Execute all registered cleanup functions before replacing DOM
      if (window.Lavdin && window.Lavdin.cleanupRegistry) {
        window.Lavdin.cleanupRegistry.forEach((fn) => {
          try {
            fn();
          } catch (e) {
            console.error("Lavdin Cleanup Error:", e);
          }
        });
        window.Lavdin.cleanupRegistry.clear();
      }

      mainContent = document.querySelector(MAIN_SELECTOR);

      if (mainContent) {
        updateActiveLinks(url);

        const settingsTarget = document.getElementById("settings-strip-target");
        if (settingsTarget) settingsTarget.innerHTML = "";

        const parser = new DOMParser();
        const tempDiv = parser.parseFromString(html, "text/html");

        const sidebarSync = tempDiv.querySelector("#ajax-sidebar-sync");
        const currentSidebar = document.getElementById("sidebar");
        if (sidebarSync && currentSidebar) {
          const incomingRole = sidebarSync.getAttribute("data-role");
          const currentRole = currentSidebar.getAttribute("data-current-role");
          if (incomingRole && currentRole && incomingRole !== currentRole) {
            console.warn("[AJAX] User role changed. Forcing full reload.");
            throw new Error("ForceReloadRoleChanged");
          }
        }

        const newTitle = tempDiv.querySelector("title");
        if (newTitle) document.title = newTitle.textContent;

        await manageHeadElements(tempDiv, url);
        if (activeRequest !== controller)
          throw new DOMException("Aborted", "AbortError");

        if (
          window._chatReborn &&
          typeof window._chatReborn.destroy === "function"
        ) {
          document.body.style.position = "";
          document.body.style.overflow = "";
          document.body.style.height = "";
          document.body.style.width = "";
          document.body.style.inset = "";
          document.documentElement.style.overflow = "";
          document.documentElement.style.position = "";
          document.documentElement.style.height = "";
          document.body.classList.remove("chat-mode-active");
          window._chatReborn.destroy();
          window._chatReborn = null;
        }

        const newFragments = tempDiv.querySelector("#lavdin-fragments");
        const oldFragments = document.getElementById("lavdin-fragments");
        const newMain = tempDiv.querySelector(MAIN_SELECTOR);
        const hash = url.includes("#") ? url.split("#")[1] : null;
        const isTabHash =
          hash &&
          (hash.startsWith("v-pills-") ||
            hash.includes("tab") ||
            hash === "dash-tabs");
        const finalUrl = responseUrl || url;
        window._lastAjaxUrl = finalUrl;

        const applyDOM = async () => {
          const syncNavbar = (id) => {
            const newNav = tempDiv.querySelector("#" + id);
            const oldNav = document.getElementById(id);
            if (newNav && oldNav) {
              oldNav.outerHTML = newNav.outerHTML;
            } else if (newNav && !oldNav) {
              document.body.appendChild(newNav);
            } else if (!newNav && oldNav) {
              oldNav.remove();
            }
          };
          syncNavbar("lavdinToolboxNavbar");
          syncNavbar("lavdinToolboxNavbarSim");
          syncNavbar("lavdinMobileBottomNav");
          
          const newSidebarSync = tempDiv.querySelector("#ajax-sidebar-sync");
          const oldSidebar = document.getElementById("sidebar");
          if (newSidebarSync && oldSidebar) {
            const incomingSidebar = newSidebarSync.content ? newSidebarSync.content.querySelector("#sidebar") : newSidebarSync.querySelector("#sidebar");
            if (incomingSidebar) {
              oldSidebar.innerHTML = incomingSidebar.innerHTML;
              oldSidebar.className = incomingSidebar.className;
            }
          }

          const newFooterSync = tempDiv.querySelector("#ajax-footer-sync");
          const oldFooter = document.getElementById("kontakt");
          if (newFooterSync && oldFooter) {
            const incomingFooter = newFooterSync.content ? newFooterSync.content.querySelector("footer") : newFooterSync.querySelector("footer");
            if (incomingFooter) {
              oldFooter.innerHTML = incomingFooter.innerHTML;
              oldFooter.className = incomingFooter.className;
            }
          }
          const newFragments = tempDiv.querySelector("#lavdin-fragments");
          const oldFragments = document.getElementById("lavdin-fragments");
          if (newFragments && oldFragments) {
            oldFragments.innerHTML = newFragments.innerHTML;
          }

          const newLateScripts = tempDiv.querySelector("#lavdin-late-scripts");
          const oldLateScripts = document.getElementById("lavdin-late-scripts");
          if (newLateScripts && oldLateScripts) {
            oldLateScripts.innerHTML = newLateScripts.innerHTML;
          }

          if (typeof bootstrap !== "undefined") {
            document.querySelectorAll(".modal, .offcanvas").forEach((el) => {
              try {
                const bModal = bootstrap.Modal.getInstance(el);
                if (bModal) {
                  bModal.hide();
                }
                const bOffcanvas = bootstrap.Offcanvas.getInstance(el);
                if (bOffcanvas) {
                  bOffcanvas.hide();
                }
              } catch (e) {
                console.warn("[AJAX] Error disposing Bootstrap instance:", e);
              }
            });
            mainContent
              .querySelectorAll('[data-bs-toggle="tooltip"]')
              .forEach((el) => {
                const instance = bootstrap.Tooltip.getInstance(el);
                if (instance) instance.dispose();
              });
            mainContent
              .querySelectorAll('[data-bs-toggle="popover"]')
              .forEach((el) => {
                const instance = bootstrap.Popover.getInstance(el);
                if (instance) instance.dispose();
              });
          }

          document
            .querySelectorAll(
              "body > .modal, body > .draft-toast, body > .offcanvas, .modal-backdrop, .offcanvas-backdrop",
            )
            .forEach((m) => m.remove());

          mainContent.innerHTML = "";
          const fragment = document.createDocumentFragment();
          const nodesToAppend = newMain
            ? newMain.childNodes
            : tempDiv.body.childNodes;
          Array.from(nodesToAppend).forEach((node) =>
            fragment.appendChild(node),
          );
          mainContent.appendChild(fragment);

          if (!hash || isTabHash) {
            window.scrollTo(0, 0);
            document.documentElement.scrollTop = 0;
            document.body.scrollTop = 0;
            document
              .querySelectorAll(
                ".main-content, .main-content-no-padding-top, .chat-page-main, .dashboard-main, .tenant-page",
              )
              .forEach((el) => (el.scrollTop = 0));
          }

          fadeInContent(mainContent, skeletonShown);

          triggerPostDOMScripts();
        };

        const triggerPostDOMScripts = async () => {
          if (typeof bootstrap !== "undefined") {
            document
              .querySelectorAll(".modal-backdrop, .tooltip, .popover")
              .forEach((el) => el.remove());
            document.body.classList.remove("modal-open");
            document.body.style.overflow = "";
            document.body.style.paddingRight = "";
            document.documentElement.style.overflow = "";

            [].slice
              .call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
              .forEach(function (el) {
                new bootstrap.Tooltip(el);
              });
            [].slice
              .call(document.querySelectorAll('[data-bs-toggle="popover"]'))
              .forEach(function (el) {
                new bootstrap.Popover(el);
              });
          }

          // Execute immediately to prevent FOUC and component popping
          await executeScripts(mainContent, responseNonce);
          const fragments = document.getElementById("lavdin-fragments");
          if (fragments) await executeScripts(fragments, responseNonce);

          const lateScripts = document.getElementById("lavdin-late-scripts");
          if (lateScripts) await executeScripts(lateScripts, responseNonce);

          if (
            window.LavdinUI &&
            typeof window.LavdinUI.initReveals === "function"
          ) {
            window.LavdinUI.initReveals();
          }
          if (
            window.LavdinSidebarAccordions &&
            typeof window.LavdinSidebarAccordions.init === "function"
          ) {
            window.LavdinSidebarAccordions.init();
          }

          window.dispatchEvent(
            new CustomEvent("lavdin:pageLoaded", { detail: { url: finalUrl } }),
          );

          setTimeout(() => {
            mainContent.style.minHeight = "";
          }, 150);

          if (hash && !isTabHash) {
            const targetEl = document.getElementById(hash);
            if (targetEl) {
              setTimeout(() => {
                const headerOffset = 100;
                const elementPosition = targetEl.getBoundingClientRect().top;
                const offsetPosition =
                  elementPosition + window.pageYOffset - headerOffset;
                window.scrollTo({ top: offsetPosition, behavior: "smooth" });
              }, 100);
            }
          }
        };

        await applyDOM();
      } else {
        console.error("[AJAX] Target main content not found");
        window.location.href = url;
        return;
      }
    } catch (error) {
      if (error.name === "AbortError") {
        if (activeRequest === controller && mainContent) {
          mainContent.style.transition =
            "opacity 0.2s ease, transform 0.2s ease";
          mainContent.style.opacity = "1";
          mainContent.style.transform = "none";
        }
        return;
      }
      console.error("AJAX Load Error:", error);

      if (activeRequest === controller && mainContent) {
        mainContent.style.transition = "opacity 0.2s ease";
        mainContent.style.opacity = "1";
        mainContent.style.transform = "none";
      }

      if (error.message === "ForceReloadBundleChanged") {
        isGracefulReload = true;
        if (loader) loader.classList.add("active");
        if (typeof window.showToast === "function") {
          window.showToast(
            "Aplikácia sa aktualizuje na novú verziu...",
            "info",
          );
        }
        setTimeout(() => {
          window.location.href = url;
        }, 500);
        return;
      }

      if (!navigator.onLine) {
        if (typeof window.showToast === "function") {
          window.showToast(
            "Ste offline. Skontrolujte pripojenie na internet.",
            "error",
          );
        } else {
          alert("Ste offline. Skontrolujte pripojenie na internet.");
        }
      } else {
        window.location.href = url;
      }
    } finally {
      if (loaderTimeout) {
        clearTimeout(loaderTimeout);
        loaderTimeout = null;
      }
      if (loader && !isGracefulReload) loader.classList.remove("active");
      activeRequest = null;
      setTimeout(() => {
        document.body.style.overflowAnchor = "";
      }, 350);
    }
  }

  function shouldHandleLink(link) {
    const url = link.href;
    if (link.hostname !== window.location.hostname) return false;
    if (IGNORED_EXTENSIONS.test(url)) return false;
    if (url.startsWith("javascript:")) return false;

    if (url.includes("#")) {
      try {
        const linkUrl = new URL(url, window.location.origin);
        const currentUrl = new URL(window.location.href);
        let linkPath = linkUrl.pathname.replace(/\/$/, "") || "/";
        let currentPath = currentUrl.pathname.replace(/\/$/, "") || "/";
        if (linkPath === "/index") linkPath = "/";
        if (currentPath === "/index") currentPath = "/";
        if (linkPath === currentPath && linkUrl.search === currentUrl.search)
          return false;
      } catch (e) {}
    }

    if (
      url.includes("/logout") ||
      url.includes("/auth/") ||
      url.includes("/login") ||
      url.includes("/register") ||
      url.includes("/session") ||
      url.includes("/auth/google") ||
      url.includes("stop_simulating") ||
      url.includes("stop_impersonating") ||
      url.includes("impersonate") ||
      url.includes("/integrations/")
    )
      return false;

    if (
      link.hasAttribute("data-no-ajax") ||
      link.hasAttribute("data-no-transition") ||
      link.getAttribute("target") === "_blank" ||
      link.getAttribute("target") === "_top"
    )
      return false;

    return true;
  }

  window.shouldHandleLink = shouldHandleLink;

  // --- HOVER INTENT PREFETCHING ---
  const prefetchMap = new Map();
  let prefetchTimer = null;

  function preloadUrl(url) {
    if (prefetchMap.has(url)) return prefetchMap.get(url);

    const controller = new AbortController();
    const promise = fetch(url, {
      method: "GET",
      headers: {
        "X-Lavdin-Ajax": "true",
        "X-Lavdin-Prefetch": "true",
        "Cache-Control": "no-cache",
      },
      credentials: "include",
      signal: controller.signal,
    })
      .then((r) => {
        if (!r.ok) throw new Error("Status " + r.status);
        const nonce = r.headers.get("X-Lavdin-Nonce");
        return r.text().then((html) => ({ html, url: r.url, nonce }));
      })
      .catch((err) => {
        prefetchMap.delete(url);
        return null;
      });

    prefetchMap.set(url, { promise, controller });

    // Cleanup cache after 5 seconds to prevent stale data
    setTimeout(() => {
      if (prefetchMap.has(url)) prefetchMap.delete(url);
    }, 5000);

    return prefetchMap.get(url);
  }

  document.addEventListener("mouseover", (e) => {
    const link = e.target.closest("a");
    if (link && shouldHandleLink(link)) {
      const urlStr = link.href;
      if (prefetchMap.has(urlStr)) return;

      prefetchTimer = setTimeout(() => {
        preloadUrl(urlStr);
      }, 65);
    }
  });

  document.addEventListener("mouseout", (e) => {
    const link = e.target.closest("a");
    if (link && prefetchTimer) {
      clearTimeout(prefetchTimer);
      prefetchTimer = null;
    }
  });

  document.addEventListener("click", (e) => {
    const link = e.target.closest("a");
    if (link && shouldHandleLink(link)) {
      e.preventDefault();
      loadPage(link.href);
    }
  });

  window.addEventListener("popstate", (e) => {
    if (e.state && e.state.lavdinChatState) {
      window._lastAjaxUrl = window.location.href;
      return;
    }
    const targetUrl =
      e.state && e.state.url ? e.state.url : window.location.href;

    try {
      const currentUrlObj = new URL(
        window._lastAjaxUrl || window.location.href,
      );
      const targetUrlObj = new URL(targetUrl, window.location.origin);
      let currentPath = currentUrlObj.pathname.replace(/\/$/, "") || "/";
      let targetPath = targetUrlObj.pathname.replace(/\/$/, "") || "/";
      if (currentPath === "/index") currentPath = "/";
      if (targetPath === "/index") targetPath = "/";

      if (
        currentPath === targetPath &&
        currentUrlObj.search === targetUrlObj.search
      ) {
        const hash = targetUrlObj.hash;
        if (hash) {
          const targetEl = document.getElementById(hash.substring(1));
          if (targetEl) {
            const headerOffset = 100;
            const elementPosition = targetEl.getBoundingClientRect().top;
            const offsetPosition =
              elementPosition + window.pageYOffset - headerOffset;
            window.scrollTo({ top: offsetPosition, behavior: "smooth" });
          }
        } else {
          window.scrollTo({ top: 0, behavior: "smooth" });
          document.documentElement.scrollTop = 0;
          document.body.scrollTop = 0;
          document
            .querySelectorAll(
              ".main-content, .main-content-no-padding-top, .chat-page-main, .dashboard-main, .tenant-page",
            )
            .forEach((el) => (el.scrollTop = 0));
        }
        window._lastAjaxUrl = targetUrl;
        return;
      }
    } catch (err) {}

    if (e.state && e.state.url) {
      loadPage(e.state.url, false);
    } else {
      loadPage(window.location.href, false);
    }
  });

  history.replaceState({ url: window.location.href }, "", window.location.href);
  window._lastAjaxUrl = window.location.href;
  window.shouldHandleLink = shouldHandleLink;
  window.loadPage = loadPage;

  function relocateModals() {
    document.querySelectorAll(".main-content .modal").forEach((modal) => {
      if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
      }
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", relocateModals);
  } else {
    relocateModals();
  }

  // PREVENT BOOTSTRAP CRASH: "this._config is undefined _initializeBackDrop"
  // If a user clicks a button targeting a modal that doesn't exist (e.g. removed by Pjax),
  // Bootstrap 5 throws an unhandled TypeError trying to initialize a modal with a null element.
  // We intercept this in the capture phase to gracefully stop the event.
  document.addEventListener(
    "click",
    function (e) {
      const toggleBtn = e.target.closest(
        '[data-bs-toggle="modal"], [data-bs-toggle="offcanvas"]',
      );
      if (toggleBtn) {
        let targetSelector = toggleBtn.getAttribute("data-bs-target");
        if (!targetSelector || targetSelector === "#") {
          const href = toggleBtn.getAttribute("href");
          if (href && href !== "#" && href.startsWith("#")) {
            targetSelector = href;
          }
        }

        if (targetSelector && targetSelector !== "#") {
          try {
            const targetEl = document.querySelector(targetSelector);
            if (!targetEl) {
              console.warn(
                `[Lavdin AJAX] Prevented crash: Modal/Offcanvas target '${targetSelector}' not found in DOM.`,
              );
              e.preventDefault();
              e.stopPropagation(); // Stops Bootstrap's delegated handler from running
            }
          } catch (err) {
            // Ignore invalid selectors
          }
        }
      }
    },
    true,
  );

  window.addEventListener("lavdin:pageLoaded", relocateModals);
})();
