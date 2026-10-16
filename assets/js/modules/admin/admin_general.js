(function () {
    function initAdminGeneral() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('subdomain_setup') === '1') {
        setTimeout(() => {
            const subDomainInput = document.querySelector('input[name="subdomain"]');
            if (subDomainInput) {
                subDomainInput.focus();
                subDomainInput.style.transition = 'all 0.5s ease';
                subDomainInput.style.boxShadow = '0 0 15px rgba(37, 99, 235, 0.8)';
                subDomainInput.style.borderColor = '#2563eb';

                // Add a temporary pulse effect
                let count = 0;
                let pulse = setInterval(() => {
                    subDomainInput.style.boxShadow = count % 2 === 0 ? '0 0 15px rgba(37, 99, 235, 0.8)' : '0 0 5px rgba(37, 99, 235, 0.4)';
                    count++;
                    if (count > 5) {
                        clearInterval(pulse);
                        subDomainInput.style.boxShadow = '';
                        subDomainInput.style.borderColor = '';
                    }
                }, 600);
            }
        }, 500); // slight delay to ensure tab is visible
    }
    }
if (document.readyState === 'loading') {
    window.LavdinDOMReady(initAdminGeneral);
} else {
    initAdminGeneral();
}
window.addEventListener('lavdin:pageLoaded', initAdminGeneral);
})();
