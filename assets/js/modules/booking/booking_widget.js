(function() {
    const _lavdin_init = function() {
        if (!window.LAVDIN_WIDGET_CONFIG || !document.getElementById('smartCalendar')) {
            return;
        }

        // Wait for SmartCalendar to load
        const initCal = setInterval(() => {
            if (typeof SmartCalendar !== 'undefined') {
                clearInterval(initCal);
                
                const companyId = window.LAVDIN_WIDGET_CONFIG ? window.LAVDIN_WIDGET_CONFIG.companyId : null;
                
                if (companyId) {
                    new SmartCalendar('smartCalendar', {
                        companyId: companyId,
                        apiBase: '/api/reservation/calendar-availability',
                        onDateSelect: function(dateStr) {
                            // Load booking wizard inside the iframe
                            const bookingUrl = '/booking?company_id=' + companyId + '&date=' + dateStr + '&embed=true';
                            window.location.href = bookingUrl;
                        }
                    });
                }
            }
        }, 50);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', _lavdin_init);
    } else {
        _lavdin_init();
    }
    window.addEventListener('lavdin:pageLoaded', _lavdin_init);
})();

