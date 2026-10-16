(function () {
    function initSuperadminSettings() {
        // ── Tab Switching ─────────────────────────────────────────
        const allTabs = document.querySelectorAll('[data-sa-tab]');
        const allPanes = document.querySelectorAll('.tab-pane[id^="sa-tab-"]');

        function switchTab(tabName) {
            // Update panes
            allPanes.forEach(p => {
                p.classList.remove('show', 'active');
            });
            const target = document.getElementById('sa-tab-' + tabName);
            if (target) {
                target.classList.add('show', 'active');
            }

            // Update nav links
            allTabs.forEach(t => {
                t.classList.toggle('active', t.getAttribute('data-sa-tab') === tabName);
            });

            // Update URL without reload
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            history.replaceState(null, '', url);

            // Load logs when tools tab is opened
            if (tabName === 'tools' && typeof window.loadAjaxLogs === 'function') {
                window.loadAjaxLogs();
            }
        }

        allTabs.forEach(tab => {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                switchTab(this.getAttribute('data-sa-tab'));
            });
        });

        // ── AJAX Error Logs ───────────────────────────────────────
        window.loadAjaxLogs = function() {
            const container = document.getElementById('ajax-log-container');
            if (!container) return;
            container.innerHTML = '<span style="color: #64748b;">Načítavam logy...</span>';

            fetch('?ajax_logs=1')
                .then(response => response.json())
                .then(data => {
                    if (data.lines && data.lines.length > 0) {
                        container.innerHTML = data.lines.join('\n');
                    } else {
                        container.innerHTML = '<span style="color: #10b981;">✓ Žiadne chyby.</span>';
                    }
                })
                .catch(() => {
                    container.innerHTML = '<span style="color: #f59e0b;">Nepodarilo sa načítať logy.</span>';
                });
        };

        const refreshBtn = document.getElementById('refreshAjaxLogsBtn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', window.loadAjaxLogs);
        }

        // Only auto-load if tools tab is visible
        const toolsPane = document.getElementById('sa-tab-tools');
        if (toolsPane && toolsPane.classList.contains('active')) {
            window.loadAjaxLogs();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSuperadminSettings);
    } else {
        initSuperadminSettings();
    }
    
    window.addEventListener('lavdin:pageLoaded', initSuperadminSettings);
})();
