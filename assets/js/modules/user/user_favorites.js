function initUserFavorites() {
    function showToast(msg) {
        const t = document.getElementById('favToast');
        if (!t) return;
        t.innerHTML = '<i class="fas fa-info-circle"></i> ' + msg;
        t.classList.add('show');
        setTimeout(() => {
            t.classList.remove('show');
        }, 3000);
    }

    document.querySelectorAll('.btn-remove-fav').forEach(btn => {
        if (btn.dataset.listenerAttached) return;
        btn.dataset.listenerAttached = 'true';
        btn.addEventListener('click', function () {
            const favId = this.getAttribute('data-id');
            removeFav(favId);
        });
    });

    function removeFav(id) {
        const fd = new FormData();
        fd.append('action', 'remove_favorite');
        fd.append('company_id', id);
        fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || (document.querySelector('meta[name="csrf-token"]')?.content || '') || '');

        fetch(window.location.href, {
            method: 'POST',
            body: fd
        })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const card = document.getElementById('fav-card-' + id);
                    if (card) {
                        card.style.transform = 'scale(0.9) translateY(20px)';
                        card.style.opacity = '0';
                        setTimeout(() => {
                            card.remove();
                            if (document.querySelectorAll('.fav-card').length === 0) {
                                if (typeof window.loadPage === 'function') {
                                    window.loadPage(window.location.href, false);
                                } else {
                                    location.reload();
                                }
                            }
                        }, 400);
                    }
                    showToast('Odstránené z obľúbených.');
                }
            }).catch(e => showToast('Chyba pri odstraňovaní.'));
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUserFavorites);
} else {
    initUserFavorites();
}
window.addEventListener('lavdin:pageLoaded', initUserFavorites);
