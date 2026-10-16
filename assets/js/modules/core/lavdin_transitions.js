/**
 * Lavdin Transitions
 * Recreated from absolute scratch to prevent race conditions.
 * Intercepts clicks and manages the page loader for non-AJAX navigations.
 */
(function() {
    "use strict";

    window.LavdinTransitions = {
        hideLoader: function() {
            // Defers to LavdinLoader if available (handles progress bar and animation safety)
            if (window.LavdinLoader && window.LavdinLoader.full && typeof window.LavdinLoader.full.hide === 'function') {
                window.LavdinLoader.full.hide();
            } else {
                // Fallback direct DOM manipulation
                document.body.classList.remove('page-transitioning', 'is-transitioning', 'system-booting');
                const booter = document.getElementById('lavdin-booter');
                if (booter) booter.classList.add('hidden');
                
                const progress = document.getElementById('ld-progress');
                if (progress) progress.style.opacity = '0';
            }
        },

        handleIntercept: function(event) {
            const target = event.target.closest('a');
            if (!target || !target.href) return;

            // Don't intercept new tabs, downloads, or javascript/mailto links
            if (target.target === '_blank' || target.hasAttribute('download')) return;
            if (target.href.startsWith('javascript:') || target.href.startsWith('mailto:') || target.href.startsWith('tel:')) return;

            try {
                const targetUrl = new URL(target.href, window.location.origin);
                const isInternal = targetUrl.origin === window.location.origin;
                
                if (!isInternal) return;

                const isSamePage = targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search;
                if (isSamePage && targetUrl.hash) return; // Ignore simple anchor links on the same page

                // Check if the Lavdin AJAX engine handles this link. 
                // If it does, we abort intercepting here because lavdin_ajax.js has its own loader/skeleton flow.
                if (typeof window.shouldHandleLink === 'function' && window.shouldHandleLink(target)) {
                    return; 
                }

                // At this point, it's a valid internal non-AJAX link (e.g. /login, /logout, or a link with data-no-ajax)
                // We show the loader to prevent a white flash while the browser requests the new page.
                document.body.classList.add('page-transitioning', 'is-transitioning');
                
                if (window.LavdinLoader && window.LavdinLoader.full) {
                    const booter = document.getElementById('lavdin-booter');
                    // Avoid race condition: only show if it's currently hidden
                    if (booter && booter.classList.contains('hidden')) {
                        window.LavdinLoader.full.show();
                    }
                }
            } catch (e) {
                console.warn("[LavdinTransitions] Error intercepting link:", e);
            }
        }
    };
})();
