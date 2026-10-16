if (!window._tutorialEventsBound) {
    window._tutorialEventsBound = true;
    document.addEventListener('error', function(e) {
        if (e.target.tagName.toLowerCase() === 'img' && e.target.classList.contains('js-fallback-img')) {
            e.target.style.display = 'none';
            if (e.target.nextElementSibling) {
                e.target.nextElementSibling.style.display = 'inline-flex';
            }
        }
    }, true);
}
