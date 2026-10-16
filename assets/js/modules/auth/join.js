window.LavdinDOMReady(function () {
    // Reveal animation
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) entry.target.classList.add('active');
        });
    }, {
        threshold: 0.1
    });
    document.querySelectorAll('.reveal-up').forEach(el => observer.observe(el));

    // Avatar upload
    const wrap = document.getElementById('avatarUploadWrap');
    const input = document.getElementById('avatarFile');
    const preview = document.getElementById('avatarPreview');
    const icon = document.getElementById('cameraIcon');
    const pathInput = document.getElementById('profile_image_path');

    if (wrap && input) {
        wrap.addEventListener('click', () => input.click());
        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;

            const fd = new FormData();
            fd.append('image', file);
            fd.append('type', 'user');
            fd.append('csrf_token', window.LAVDIN ? window.LAVDIN.CSRF_TOKEN : (document.querySelector('meta[name="csrf-token"]')?.content || ''));

            wrap.style.opacity = '0.5';
            fetch('/api/user/upload-avatar', {
                method: 'POST',
                body: fd
            })
                .then(r => r.json())
                .then(data => {
                    wrap.style.opacity = '1';
                    if (data.success) {
                        preview.src = data.data.path;
                        preview.style.display = 'block';
                        icon.style.display = 'none';
                        pathInput.value = data.data.path;
                    } else {
                        alert(data.error);
                    }
                })
                .catch(() => {
                    wrap.style.opacity = '1';
                    alert('Chyba pri nahrávaní.');
                });
        });
    }
});
