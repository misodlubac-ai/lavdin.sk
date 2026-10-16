(function () {
    function initBookingSummary() {
        // Mirror desktop summary to mobile drawer
        const fields = ['sum-company', 'sum-service', 'sum-employee', 'sum-datetime', 'sum-total', 'sum-addons', 'sum-discount'];
        fields.forEach(id => {
            const desktopEl = document.getElementById(id);
            const mobileEl = document.getElementById('mob-' + id);
            if (desktopEl && mobileEl) {
                const observer = new MutationObserver(() => {
                    mobileEl.innerHTML = desktopEl.innerHTML;
                    mobileEl.className = desktopEl.className;
                });
                observer.observe(desktopEl, { childList: true, characterData: true, subtree: true, attributes: true, attributeFilter: ['class'] });

                // Initial sync
                mobileEl.innerHTML = desktopEl.innerHTML;
                mobileEl.className = desktopEl.className;
            }
        });

        const discountRowDesktop = document.getElementById('sum-discount-row');
        const discountRowMobile = document.getElementById('mob-sum-discount-row');
        if (discountRowDesktop && discountRowMobile) {
            const rowObserver = new MutationObserver(() => {
                discountRowMobile.className = discountRowDesktop.className;
            });
            rowObserver.observe(discountRowDesktop, { attributes: true, attributeFilter: ['class'] });
            discountRowMobile.className = discountRowDesktop.className;
        }
    }

    if (document.readyState === 'loading') {
        if (typeof window.LavdinDOMReady === 'function') {
            window.LavdinDOMReady(initBookingSummary);
        } else {
            document.addEventListener('DOMContentLoaded', initBookingSummary);
        }
    } else {
        initBookingSummary();
    }
    window.addEventListener('lavdin:pageLoaded', initBookingSummary);
})();
