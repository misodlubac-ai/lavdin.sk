function initLandingAnimations() {
    const animElements = document.querySelectorAll('.lnd-anim');
    
    if ('IntersectionObserver' in window) {
        const animObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('lnd-anim-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            root: null,
            threshold: 0.1,
            rootMargin: "0px 0px -50px 0px"
        });
        
        animElements.forEach(el => animObserver.observe(el));
    } else {
        // Fallback for older browsers
        animElements.forEach(el => el.classList.add('lnd-anim-visible'));
    }

    initLandingHeroSearchTyper();
}

/**
 * Hero search bar "typing" demo: cycles through example queries inside
 * [data-lnd-typer]. Skipped for prefers-reduced-motion; pauses while the bar
 * is off-screen or the tab is hidden; idempotent across lavdin:pageLoaded.
 */
function initLandingHeroSearchTyper() {
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('[data-lnd-typer]').forEach(host => {
        if (host.dataset.lndTyperReady) return;
        host.dataset.lndTyperReady = '1';
        if (reduceMotion) return;

        let phrases;
        try {
            phrases = JSON.parse(host.dataset.lndTyper);
        } catch (e) {
            return;
        }
        const out = host.querySelector('.lnd-hs-typed');
        if (!out || !Array.isArray(phrases) || !phrases.length) return;

        let phraseIdx = 0;
        let charIdx = 0;
        let deleting = false;
        let timer = null;
        let inView = true;

        const schedule = ms => {
            clearTimeout(timer);
            timer = setTimeout(tick, ms);
        };

        const resume = () => {
            if (timer === null && inView && !document.hidden && host.isConnected) schedule(350);
        };

        function tick() {
            if (!host.isConnected) {
                clearTimeout(timer);
                document.removeEventListener('visibilitychange', resume);
                return;
            }
            if (!inView || document.hidden) {
                timer = null;
                return;
            }
            const word = String(phrases[phraseIdx]);

            if (!deleting) {
                charIdx++;
                out.textContent = word.slice(0, charIdx);
                if (charIdx >= word.length) {
                    deleting = true;
                    schedule(1700);
                } else {
                    schedule(65 + Math.random() * 45);
                }
                return;
            }

            charIdx--;
            out.textContent = word.slice(0, charIdx);
            if (charIdx <= 0) {
                deleting = false;
                phraseIdx = (phraseIdx + 1) % phrases.length;
                schedule(450);
            } else {
                schedule(32);
            }
        }

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(entries => {
                inView = entries[entries.length - 1].isIntersecting;
                resume();
            }).observe(host);
        }
        document.addEventListener('visibilitychange', resume);

        // Let the static placeholder be read first, then start the demo.
        schedule(1800);
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initLandingAnimations);
} else {
    initLandingAnimations();
}

window.addEventListener("lavdin:pageLoaded", initLandingAnimations);

