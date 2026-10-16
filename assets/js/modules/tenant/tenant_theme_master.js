document.addEventListener('DOMContentLoaded', function() {
    function handleHash() {
        var hash = window.location.hash;
        if (!hash) return;

        var tabMapping = {
            '#sluzby': '#tab-services',
            '#o-nas': '#tab-overview', // moved about_story to overview
            '#kontakt': '#tab-overview',
            '#products': '#tab-overview'
        };

        var tabId = tabMapping[hash];
        if (tabId) {
            var tabEl = document.querySelector(tabId);
            if (tabEl) {
                var tab = new bootstrap.Tab(tabEl);
                tab.show();

                setTimeout(() => {
                    var target = document.querySelector(hash);
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }, 150);
            }
        }
    }
    handleHash();
    window.addEventListener('hashchange', handleHash);
    document.querySelectorAll('#tenantNavbar .nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            var href = this.getAttribute('href');
            if (href && href.startsWith('/#') && window.location
                .pathname === '/') {
                e.preventDefault();
                window.history.pushState(null, null, href.substring(1));
                handleHash();
            }
        });
    });
});
