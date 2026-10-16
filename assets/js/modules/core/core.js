(function() {
/**
 * Core UI Module for Lavdin
 * Service filter functionality (used in theme_compact tenant pages).
 * Note: Scroll reveal animations are handled exclusively by LavdinUI.initReveals()
 * in lavdin_ui_core.js — do NOT add a competing IntersectionObserver here.
 */

function initServiceFilter() {
    const searchInput = document.getElementById('serviceSearchInput');
    const filterButtons = document.querySelectorAll('.nav-link-pill[data-category], [data-category]');
    const serviceRows = document.querySelectorAll('.service-row-premium, .svc-item');
    const categoryGroups = document.querySelectorAll('.service-category-group');

    // Abort if no filter elements exist on this specific page
    if (!searchInput && filterButtons.length === 0) return;

    function filterServices() {
        const searchTerm = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const activeBtn = document.querySelector('.nav-link-pill.active, [data-category].active');
        const activeCategory = activeBtn ? activeBtn.getAttribute('data-category') : 'all';

        // 1. Filter Individual Rows
        serviceRows.forEach(row => {
            const rowSearchText = row.getAttribute('data-search-term') || '';
            const rowGroup = row.closest('.service-category-group');
            const rowCategory = rowGroup ? rowGroup.getAttribute('data-cat-slug') : '';

            const matchesSearch = rowSearchText.includes(searchTerm);
            const matchesCategory = activeCategory === 'all' || rowCategory === activeCategory;

            // Use '' instead of 'flex' to let your CSS handle the specific display type
            row.style.display = (matchesSearch && matchesCategory) ? '' : 'none';
        });

        // 2. Hide Empty Category Groups
        categoryGroups.forEach(group => {
            const rows = Array.from(group.querySelectorAll('.service-row-premium'));
            const hasVisibleRows = rows.some(r => r.style.display !== 'none');

            // Hide the group if it has no visible rows, otherwise revert to CSS default
            group.style.display = hasVisibleRows ? '' : 'none';
        });
    }

    // Attach listeners safely to prevent SPA duplication
    if (searchInput && !searchInput.dataset.filterInit) {
        searchInput.addEventListener('input', filterServices);
        searchInput.dataset.filterInit = 'true';
    }

    filterButtons.forEach(btn => {
        if (!btn.dataset.filterInit) {
            btn.addEventListener('click', (e) => {
                filterButtons.forEach(b => b.classList.remove('active'));
                e.currentTarget.classList.add('active');
                filterServices();
            });
            btn.dataset.filterInit = 'true';
        }
    });
}

// Auto-initialize when DOM is ready and on AJAX load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initServiceFilter);
} else {
    initServiceFilter();
}

window.addEventListener('lavdin:pageLoaded', initServiceFilter);

})();

/**
 * UI Enhancements: Global Toast Notification System
 * Requires SweetAlert2
 */
window.LavdinToast = window.LavdinToast || (function() {
    let toastMixIn = null;

    function getToastMixin() {
        if (!toastMixIn && typeof Swal !== 'undefined') {
            toastMixIn = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: 'var(--color-bg-main)',
                color: 'var(--color-text-main)',
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });
        }
        return toastMixIn;
    }

    return {
        success: function(message, title = '') {
            const t = getToastMixin();
            if (t) t.fire({ icon: 'success', title: title || message, text: title ? message : '' });
            else console.log('Success:', message);
        },
        error: function(message, title = '') {
            const t = getToastMixin();
            if (t) t.fire({ icon: 'error', title: title || message, text: title ? message : '' });
            else console.error('Error:', message);
        },
        info: function(message, title = '') {
            const t = getToastMixin();
            if (t) t.fire({ icon: 'info', title: title || message, text: title ? message : '' });
            else console.info('Info:', message);
        }
    };
})();

/**
 * UI Enhancements: Spotlight Search Shortcut (Cmd/Ctrl + K)
 */
if (typeof window.LavdinDOMReady === 'function') {
    window.LavdinDOMReady(() => {
        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                e.preventDefault();
                const searchModalEl = document.getElementById('searchEngineModal');
                if (searchModalEl) {
                    // Assuming Bootstrap 5 is available
                    if (typeof bootstrap !== 'undefined') {
                        const modalInstance = bootstrap.Modal.getOrCreateInstance(searchModalEl);
                        modalInstance.show();
                        
                        // Focus the input after modal is shown
                        searchModalEl.addEventListener('shown.bs.modal', () => {
                            const input = searchModalEl.querySelector('input[name="q"]');
                            if (input) input.focus();
                        }, { once: true });
                    }
                }
            }
        });
    });
}

/**
 * UI Enhancements: Proactive Client-Side Form Validation
 */
if (typeof window.LavdinDOMReady === 'function') {
    window.LavdinDOMReady(() => {
        const forms = document.querySelectorAll('.needs-validation, form');
        
        forms.forEach(form => {
            // Ignore search forms
            if (form.id === 'classicSearchForm' || form.getAttribute('method') === 'GET') return;

            const inputs = form.querySelectorAll('input, select, textarea');
            
            inputs.forEach(input => {
                // Remove error styling on input
                input.addEventListener('input', () => {
                    if (input.classList.contains('is-invalid')) {
                        input.classList.remove('is-invalid');
                        if (input.checkValidity()) {
                            input.classList.add('is-valid');
                        }
                    }
                });

                // Validate on blur
                input.addEventListener('blur', () => {
                    if (input.value.trim() !== '') {
                        if (!input.checkValidity()) {
                            input.classList.add('is-invalid');
                            input.classList.remove('is-valid');
                        } else {
                            input.classList.remove('is-invalid');
                            input.classList.add('is-valid');
                        }
                    }
                });
            });

            // Prevent submission if invalid
            form.addEventListener('submit', (event) => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                    
                    // Highlight all invalid fields
                    inputs.forEach(input => {
                        if (!input.checkValidity()) {
                            input.classList.add('is-invalid');
                        }
                    });
                    
                    // Trigger global toast if available
                    if (window.LavdinToast) {
                        window.LavdinToast.error('Prosím, skontrolujte chyby vo formulári.', 'Chyba validácie');
                    }
                }
                form.classList.add('was-validated');
            }, false);
        });
    });
}