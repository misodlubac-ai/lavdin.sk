if (!window._lockedFeatureEventsBound) {
    window._lockedFeatureEventsBound = true;
    document.addEventListener('click', function(e) {
        let el = e.target.closest('.locked-feature, [data-locked="1"]');
        if (el) {
            const target = el.getAttribute("data-bs-target") || el.getAttribute("data-target-pill");

            if (target && target.startsWith("#v-pills-")) {
                const container = document.querySelector('.settings-content-area');
                if (container) {
                    setTimeout(function() {
                        container.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 50);
                }
            }
            
            if (target === "#upgradeModal") {
                return; // Let bootstrap handle the modal
            }

            e.preventDefault();
            e.stopPropagation();

            const message = 'Na odomknutie tejto sekcie potrebujete vyšší plán predplatného.';
            
            if (typeof Swal !== 'undefined') {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                });
                Toast.fire({
                    icon: 'info',
                    title: message
                });
            } else if (window.LavdinToast) {
                window.LavdinToast.showInfo(message);
            } else {
                // Fallback to a custom styled alert instead of native alert if possible, or just native
                alert(message);
            }
        }
    }, true);
}
