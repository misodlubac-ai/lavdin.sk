(function() {
    if (window.LAVDIN && window.LAVDIN.lockedViews) {
        window.LAVDIN.lockedViews.forEach(function(view) {
            const links = document.querySelectorAll(`[data-bs-target="#v-pills-${view}"], [data-target-pill="#v-pills-${view}"]`);
            links.forEach(function(link) {
                link.setAttribute('data-locked', '1');
            });
        });
    }
})();
