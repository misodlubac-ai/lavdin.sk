window.LavdinDOMReady( () => {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) entry.target.classList.add('active');
        });
    }, {
        threshold: 0.1
    });
    document.querySelectorAll('.reveal-up').forEach(el => observer.observe(el));

    // Elegant input focus/blur effects
    document.querySelectorAll('.auth-input-elegant').forEach(input => {
        input.addEventListener('focus', function () {
            this.style.borderColor = 'var(--pm-blue)';
            this.style.boxShadow = '0 0 0 3px rgba(59,130,246,0.1)';
        });
        input.addEventListener('blur', function () {
            this.style.borderColor = 'var(--color-border)';
            this.style.boxShadow = 'none';
        });
    });

    // Forgot password link hover
    const forgotLink = document.querySelector('.auth-forgot-link');
    if (forgotLink) {
        forgotLink.addEventListener('mouseover', function () { this.style.opacity = '0.8'; });
        forgotLink.addEventListener('mouseout', function () { this.style.opacity = '1'; });
    }

    // Google button hover
    const googleBtn = document.querySelector('.auth-google-btn-elegant');
    if (googleBtn) {
        googleBtn.addEventListener('mouseover', function () { this.style.background = 'var(--color-bg-subtle)'; });
        googleBtn.addEventListener('mouseout', function () { this.style.background = 'var(--color-bg-card)'; });
    }
});
