(() => {
    if ("undefined" === typeof window) return;

    const API_URL = "/api/app/analytics";
    const startTime = Date.now();
    let exited = false;
    let exitDest = null;
    let clicks = [];

    let sessionId = sessionStorage.getItem("lavdin_analytics_sid");
    if (!sessionId) {
        sessionId = "sid_" + Math.random().toString(36).substring(2, 15) + Date.now().toString(36);
        sessionStorage.setItem("lavdin_analytics_sid", sessionId);
    }

    const pageViewId = "pvid_" + Math.random().toString(36).substring(2, 15) + Date.now().toString(36);

    function getUtmParams() {
        const params = new URLSearchParams(window.location.search);
        return {
            utm_source: params.get("utm_source") || null,
            utm_medium: params.get("utm_medium") || null,
            utm_campaign: params.get("utm_campaign") || null
        };
    }

    const utmData = getUtmParams();

    function send(action, useBeacon = false) {
        const elapsed = Math.round((Date.now() - startTime) / 1000);
        const payload = {
            action: action,
            page_view_id: pageViewId,
            session_id: sessionId,
            page_url: window.location.href,
            page_title: document.title,
            referrer: document.referrer,
            duration: elapsed,
            clicks_data: clicks,
            exit_destination: exitDest,
            utm_source: utmData.utm_source,
            utm_medium: utmData.utm_medium,
            utm_campaign: utmData.utm_campaign
        };

        if (useBeacon && "function" === typeof navigator.sendBeacon) {
            const blob = new Blob([JSON.stringify(payload)], { type: "application/json" });
            navigator.sendBeacon(API_URL, blob);
        } else if ("function" === typeof fetch) {
            fetch(API_URL, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload),
                keepalive: true
            }).catch(() => {});
        }
    }

    function handleExit() {
        if (!exited) {
            exited = true;
            send("exit", true);
        }
    }

    function recordClick(evt) {
        try {
            let target = evt.target;
            if (!target) return;

            let el = target;
            while (el && el !== document.body) {
                const tag = el.tagName;
                if (tag === "A" || tag === "BUTTON" || tag === "INPUT" || tag === "SELECT") {
                    break;
                }
                el = el.parentElement;
            }

            const resolved = (el && el !== document.body) ? el : target;
            const tag = resolved.tagName;

            let href = null;
            if (tag === "A") {
                href = resolved.getAttribute("href");
            } else {
                const parentLink = resolved.closest("a");
                if (parentLink) href = parentLink.getAttribute("href");
            }

            if (href && !href.startsWith("javascript:") && !href.startsWith("#")) {
                exitDest = href;
                try {
                    const a = document.createElement("a");
                    a.href = href;
                    exitDest = a.href;
                } catch (_) {}
            }

            let selector = tag.toLowerCase();
            if (resolved.id) {
                selector += "#" + resolved.id;
            } else {
                const rawClass = typeof resolved.className === 'string' ? resolved.className : '';
                if (rawClass) {
                    const classes = rawClass.trim().split(/\s+/).filter(c => c && !c.includes(':'));
                    if (classes.length) selector += "." + classes.join('.');
                }
            }

            const text = (resolved.innerText || resolved.value || "").trim().replace(/\s+/g, " ").substring(0, 100);
            clicks.push({ tag: tag, selector: selector, text: text, href: href, time: Math.round((Date.now() - startTime) / 1000) });
            if (clicks.length > 50) clicks.shift();
        } catch (err) {}
    }

    window.lavdinTrackEvent = function (category, action, label, value) {
        if (!category || !action) return;
        const payload = {
            action: "event",
            page_view_id: pageViewId,
            session_id: sessionId,
            page_url: window.location.href,
            page_title: document.title,
            event_category: String(category).substring(0, 100),
            event_action: String(action).substring(0, 100),
            event_label: label ? String(label).substring(0, 255) : null,
            event_value: parseInt(value, 10) || 1
        };

        if ("function" === typeof fetch) {
            fetch(API_URL, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload),
                keepalive: true
            }).catch(() => {});
        }
    };

    send("enter");

    if (window._lavdinAnalyticsHeartbeat) clearInterval(window._lavdinAnalyticsHeartbeat);
    window._lavdinAnalyticsHeartbeat = setInterval(function () {
        "use strict";
        if (!exited) send("heartbeat");
    }, 60000);

    // ─── SPA-SAFE EVENT LISTENERS ───
    if (!window._lavdinAnalyticsEventsBound) {
        document.addEventListener("click", function (evt) {
            if (window.requestIdleCallback) {
                requestIdleCallback(() => recordClick(evt), { timeout: 200 });
            } else {
                setTimeout(() => recordClick(evt), 0);
            }
        }, false);
        
        document.addEventListener("visibilitychange", function () {
            if (document.visibilityState === "hidden") {
                handleExit();
            } else {
                exited = false;
            }
        });
        
        window.addEventListener("pagehide", handleExit);
        window._lavdinAnalyticsEventsBound = true;
    }

    function checkPurchaseConversion() {
        const el = document.getElementById("purchaseSuccessData");
        if (el) {
            const txId = el.getAttribute("data-transaction-id");
            if (txId && !el.dataset.fired) {
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push({
                    event: "purchase_success",
                    value: parseFloat(el.getAttribute("data-value")) || 20.00,
                    currency: "EUR",
                    transaction_id: txId,
                });
                el.dataset.fired = "true";
            }
        }
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", checkPurchaseConversion);
    } else {
        checkPurchaseConversion();
    }
    window.addEventListener("lavdin:pageLoaded", checkPurchaseConversion);
})();
