// Role management scripts
function initSuperadminRoles() {
    document.querySelectorAll('.js-delete-role-form').forEach(function(form) {
        // Avoid duplicate listeners
        if (form.dataset.listenerAttached) return;
        form.dataset.listenerAttached = 'true';
        form.addEventListener('submit', function(e) {
            if (!confirm('Naozaj zmazať túto rolu? Táto akcia je nenávratná.')) {
                e.preventDefault();
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSuperadminRoles);
} else {
    initSuperadminRoles();
}
window.addEventListener('lavdin:pageLoaded', initSuperadminRoles);
