(function() {
    'use strict';
    
    window.LAVDIN = window.LAVDIN || {};
    const nonce = window.LAVDIN.NONCE || '';
    const isAuthPage = window.LAVDIN.IS_AUTH_PAGE || false;

    // Note: Google Tag Manager, Google Analytics, Google Ads, and Facebook Pixel
    // They have been removed from this bundled JS file to prevent duplicate tracking.

    // 2. Microsoft Clarity
    (function(c, l, a, r, i, t, y) {
        c[a] = c[a] || function() {
            (c[a].q = c[a].q || []).push(arguments)
        };
        t = l.createElement(r);
        t.async = 1;
        t.src = "https://www.clarity.ms/tag/" + i;
        if (nonce) t.setAttribute('nonce', nonce);
        y = l.getElementsByTagName(r)[0];
        if (y && y.parentNode) {
            y.parentNode.insertBefore(t, y);
        } else {
            document.head.appendChild(t);
        }
    })(window, document, "clarity", "script", "wxjo037swr");
})();
