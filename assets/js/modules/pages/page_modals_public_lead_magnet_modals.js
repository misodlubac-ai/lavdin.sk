(function() {
        const _lavdin_init = function() {
            // Lead Magnet Logic
            var isTest = window.location.search.includes('test_modal=1');
            var leadModalShown = sessionStorage.getItem('leadModalShown');

            if (!leadModalShown || isTest) {
                function showLeadModal() {
                    var modalEl = document.getElementById('leadMagnetModal');
                    if (!modalEl) {
                        console.warn('leadMagnetModal element not found in DOM.');
                        return;
                    }
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        var leadModal = new bootstrap.Modal(modalEl);
                        leadModal.show();
                        sessionStorage.setItem('leadModalShown', 'true');
                    } else {
                        console.warn('Bootstrap not yet available, retrying in 1s...');
                        setTimeout(showLeadModal, 1000);
                    }
                }
                // Show after 3 seconds if not already shown
                setTimeout(function() {
                    if (!sessionStorage.getItem('leadModalShown') || isTest) {
                        showLeadModal();
                    }
                }, 3000);
            }

            var leadForm = document.getElementById('leadCaptureForm');
            if (leadForm) {
                leadForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    var email = document.getElementById('leadEmail').value;
                    fetch('/api/marketing/lead', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'email=' + encodeURIComponent(email) + '&source=discount_popup'
                    }).then(function() {
                        leadForm.style.display = 'none';
                        document.getElementById('leadMagnetThanks').style.display = 'block';

                        // Fire Google Ads Event (Micro-Conversion)
                        if (typeof gtag === 'function') {
                            gtag('event', 'generate_lead', {
                                'event_category': 'lead',
                                'event_label': '10_percent_discount'
                            });
                        }
                    });
                });
            }
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', _lavdin_init);
        else _lavdin_init();
    })();
