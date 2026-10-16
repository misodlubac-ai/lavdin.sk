function initCompanyOpeningHours() {
    document.querySelectorAll('.closed-toggle').forEach(toggle => {
        if (toggle.dataset.listenerAttached) return;
        toggle.dataset.listenerAttached = 'true';
        toggle.addEventListener('change', function () {
            const day = this.dataset.day;
            const inputs = document.querySelectorAll('.day-' + day);
            inputs.forEach(input => {
                input.disabled = this.checked;
                if (this.checked) input.value = '';
            });
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCompanyOpeningHours);
} else {
    initCompanyOpeningHours();
}
window.addEventListener('lavdin:pageLoaded', initCompanyOpeningHours);
