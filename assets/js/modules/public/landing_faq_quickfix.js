function initLandingFaqQuickfix() {
    if (!window.lndFaqInitialized) {
        window.lndFaqInitialized = true;

        document.body.addEventListener('click', function(e) {
            const btn = e.target.closest('.lnd-faq-btn');
            if (!btn) return;

            const parent = btn.closest('.lnd-faq-item');
            if (!parent) return;

            const isOpen = parent.classList.contains('open');

            // Close all
            document.querySelectorAll('.lnd-faq-item').forEach(item => {
                item.classList.remove('open');
                const b = item.querySelector('.lnd-faq-btn');
                const p = item.querySelector('.lnd-faq-body');
                if (b) b.setAttribute('aria-expanded', 'false');
                if (p) p.setAttribute('aria-hidden', 'true');
            });

            // Open clicked if it wasn't already open
            if (!isOpen) {
                parent.classList.add('open');
                btn.setAttribute('aria-expanded', 'true');
                const p = parent.querySelector('.lnd-faq-body');
                if (p) p.setAttribute('aria-hidden', 'false');
            }
        });
    }

    // Reveal animations on scroll
    const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.1
    };

    const observer = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('.reveal-up:not(.active)').forEach(el => {
        observer.observe(el);
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initLandingFaqQuickfix);
} else {
    initLandingFaqQuickfix();
}

window.addEventListener("lavdin:pageLoaded", initLandingFaqQuickfix);