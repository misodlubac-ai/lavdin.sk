if (!window._superadminRolesEventsBound) {
    window._superadminRolesEventsBound = true;
    document.addEventListener('click', function(e) {
        if (e.target.closest('.js-role-perm-cb') || e.target.closest('.js-role-perm-label')) {
            e.stopPropagation();
        } else if (e.target.closest('.js-role-perm-row')) {
            const targetId = e.target.closest('.js-role-perm-row').dataset.target;
            const targetEl = document.getElementById(targetId);
            if (targetEl) targetEl.click();
        }
    });
}
