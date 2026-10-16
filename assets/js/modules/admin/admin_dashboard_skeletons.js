function initDashboardSkeletons() {
    // Simulate perceived loading time for dashboard stats
    setTimeout(function() {
        document.querySelectorAll('.stat-skeleton').forEach(function(el) {
            el.classList.add('d-none');
        });
        document.querySelectorAll('.stat-actual').forEach(function(el) {
            el.classList.remove('d-none');
            // Add a subtle fade-in effect
            el.style.opacity = '0';
            // Force reflow
            void el.offsetWidth;
            el.style.transition = 'opacity 0.3s ease-in';
            el.style.opacity = '1';
        });
    }, 400); // 400ms loading effect
}

window.addEventListener("lavdin:pageLoaded", initDashboardSkeletons);
if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDashboardSkeletons);
} else {
    initDashboardSkeletons();
}
