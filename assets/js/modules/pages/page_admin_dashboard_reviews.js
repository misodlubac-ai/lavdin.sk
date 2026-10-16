if (!window._reviewsEventsBound) {
    window._reviewsEventsBound = true;
    document.addEventListener('click', function(e) {
        const shareBtn = e.target.closest('.js-trigger-share-link');
        if (shareBtn) {
            const target = document.querySelector('.fs-celebration-url-copy');
            if (target) target.click();
        }
    });
}
