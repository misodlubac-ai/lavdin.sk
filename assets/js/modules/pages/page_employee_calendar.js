if (!window._calendarEventsBound) {
    window._calendarEventsBound = true;
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('js-calendar-date-picker')) {
            window.location.href = '?date=' + e.target.value;
        }
    });
}
