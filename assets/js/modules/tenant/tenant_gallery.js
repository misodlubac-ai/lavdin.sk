function initGalleryAndLightbox() {
    // 1. Gallery Filtering
    const filterBtns = document.querySelectorAll('[data-gallery-cat]');
    const galleryItems = document.querySelectorAll('[data-gallery-slug]');
    
    filterBtns.forEach(btn => {
        if (!btn.dataset.galleryInit) {
            btn.dataset.galleryInit = 'true';
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const cat = this.getAttribute('data-gallery-cat');
                
                galleryItems.forEach(item => {
                    if (cat === 'all' || item.getAttribute('data-gallery-slug') === cat) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }
    });

    // 2. Lightbox functionality
    const lb = document.getElementById('compactGalleryLightbox');
    if (!lb) return;
    
    const lbImg = document.getElementById('clImg');
    const lbCaption = document.getElementById('clCaption');
    const clClose = document.getElementById('clClose');
    const clPrev = document.getElementById('clPrev');
    const clNext = document.getElementById('clNext');
    
    let currentGalleryImages = [];
    let currentIndex = 0;
    
    function updateGalleryImages() {
        currentGalleryImages = [];
        const visibleItems = document.querySelectorAll('.pm-gallery-item');
        visibleItems.forEach((el) => {
            const col = el.closest('[data-gallery-slug]');
            if (col && col.style.display !== 'none') {
                currentGalleryImages.push({
                    src: el.getAttribute('data-src'),
                    title: el.getAttribute('data-title'),
                    el: el
                });
            }
        });
    }

    function showImage(index) {
        if (currentGalleryImages.length === 0) return;
        if (index < 0) index = currentGalleryImages.length - 1;
        if (index >= currentGalleryImages.length) index = 0;
        
        currentIndex = index;
        const item = currentGalleryImages[currentIndex];
        
        lbImg.src = item.src;
        lbCaption.textContent = item.title || '';
    }

    document.querySelectorAll('.pm-gallery-item').forEach(item => {
        item.style.cursor = 'pointer';
        if (!item.dataset.lbInit) {
            item.dataset.lbInit = 'true';
            item.addEventListener('click', function() {
                updateGalleryImages();
                const src = this.getAttribute('data-src');
                currentIndex = currentGalleryImages.findIndex(img => img.src === src);
                if (currentIndex === -1) currentIndex = 0;
                
                showImage(currentIndex);
                lb.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        }
    });

    function closeLb() {
        lb.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (!lb.dataset.lbEventsInit) {
        lb.dataset.lbEventsInit = 'true';
        if (clClose) clClose.addEventListener('click', closeLb);
        if (clPrev) clPrev.addEventListener('click', () => showImage(currentIndex - 1));
        if (clNext) clNext.addEventListener('click', () => showImage(currentIndex + 1));
        
        lb.addEventListener('click', function(e) {
            if (e.target === lb || e.target.classList.contains('pm-lb-content')) {
                closeLb();
            }
        });
        
        document.addEventListener('keydown', function(e) {
            if (!lb.classList.contains('active')) return;
            if (e.key === 'Escape') closeLb();
            if (e.key === 'ArrowLeft') showImage(currentIndex - 1);
            if (e.key === 'ArrowRight') showImage(currentIndex + 1);
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGalleryAndLightbox);
} else {
    initGalleryAndLightbox();
}

window.addEventListener('lavdin:pageLoaded', initGalleryAndLightbox);
