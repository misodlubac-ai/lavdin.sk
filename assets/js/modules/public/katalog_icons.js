(function () {
    function initkatalogIcons() {
        const container = document.getElementById('categoryScrollContainer');
        const leftBtn = document.getElementById('catScrollLeftBtn');
        const rightBtn = document.getElementById('catScrollRightBtn');
        if (container && leftBtn && rightBtn) {
            if (container.dataset.iconsInitBound) return;
            container.dataset.iconsInitBound = '1';

            leftBtn.addEventListener('click', (e) => {
                e.preventDefault();
                container.scrollBy({
                    left: -250,
                    behavior: 'smooth'
                });
            });
            rightBtn.addEventListener('click', (e) => {
                e.preventDefault();
                container.scrollBy({
                    left: 250,
                    behavior: 'smooth'
                });
            });

            const updateButtons = () => {
                if (container.scrollWidth <= container.clientWidth) {
                    leftBtn.style.display = 'none';
                    rightBtn.style.display = 'none';
                    return;
                }
                leftBtn.style.display = container.scrollLeft > 0 ? 'flex' : 'none';
                rightBtn.style.display = container.scrollLeft < (container.scrollWidth - container.clientWidth -
                    5) ? 'flex' : 'none';
            };
            container.addEventListener('scroll', updateButtons);
            window.addEventListener('resize', updateButtons);
            // Initial check after a short delay to ensure rendering is complete
            setTimeout(updateButtons, 100);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initkatalogIcons);
    } else {
        initkatalogIcons();
    }

    window.addEventListener('lavdin:pageLoaded', function() {
        if (document.getElementById('categoryScrollContainer')) {
            initkatalogIcons();
        }
    });
})();
