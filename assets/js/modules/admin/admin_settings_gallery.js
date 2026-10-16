(function () {
    "use strict";

    function initGalleryLogic() {
        if (!document.querySelector('.settings-main-container')) return;

        /**
         * GALLERY LOGIC (AJAX Deletion)
         */
        if (!window._adminGalleryInited) {
            window._adminGalleryInited = true;

            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-delete-gallery');
                if (!btn) return;

                e.preventDefault();
                const galleryId = btn.dataset.id;
                
                const csrfTokenInput = document.querySelector('input[name="csrf_token"]');
                const csrfToken = ((document.querySelector('meta[name="csrf-token"]')?.content || '') || '');

                const formData = new FormData();
                formData.append('action', 'delete_gallery');
                formData.append('gallery_id', galleryId);
                formData.append('csrf_token', csrfToken);

                // Show loading state
                const originalHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                const url = new URL('settings', window.location.href);
                url.searchParams.set('ajax', '1');
                url.searchParams.set('view', 'page-gallery');
                const ajaxUrl = url.pathname + url.search;

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            window.location.reload();
                        } else {
                            btn.disabled = false;
                            btn.innerHTML = originalHtml;
                            alert(data.error || 'Nastala chyba pri odstraňovaní.');
                        }
                    })
                    .catch(err => {
                        btn.disabled = false;
                        btn.innerHTML = originalHtml;
                        console.error('Gallery Delete Error:', err);
                        alert('Nepodarilo sa spojiť so serverom.');
                    });
            });

            /**
             * PAGE GALLERY MODULE LOGIC
             */
            // Add Gallery Category
            const btnAdd = document.getElementById('btnAddGalleryCat');
            const inputName = document.getElementById('gallery_cat_name_input');
            if (btnAdd && inputName) {
                btnAdd.addEventListener('click', function(e) {
                    e.preventDefault();
                    const name = inputName.value.trim();
                    if (!name) {
                        inputName.focus();
                        return;
                    }
                    const form = document.getElementById('mainSettingsForm');
                    const csrfInput = form ? form.querySelector('[name="csrf_token"]') : null;
                    const csrf = (document.querySelector('meta[name="csrf-token"]')?.content || '');
                    const fd = new FormData();
                    fd.append('action', 'add_gallery_category');
                    fd.append('gallery_cat_name', name);
                    fd.append('csrf_token', csrf);
                    const url = form ? (form.getAttribute('action') || window.location.href) : window.location.href;
                    fetch(url + (url.includes('?') ? '&' : '?') + 'ajax=1', {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }).then(r => r.json()).then(d => {
                        if (d.reload) window.location.reload();
                        else if (d.error) alert(d.error);
                    }).catch(() => alert('Chyba siete.'));
                });
                inputName.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        btnAdd.click();
                    }
                });
            }

            // Delete Gallery Category
            document.querySelectorAll('.js-delete-gallery-cat').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const catId = this.dataset.id;
                    const catName = this.dataset.name;
                    if (!confirm('Odstrániť kategóriu "' + catName + '"? Fotografie budú presunuté do "Bez kategórie".')) return;
                    const form = document.getElementById('mainSettingsForm');
                    const csrfInput = form ? form.querySelector('[name="csrf_token"]') : null;
                    const csrf = (document.querySelector('meta[name="csrf-token"]')?.content || '');
                    const fd = new FormData();
                    fd.append('action', 'delete_gallery_category');
                    fd.append('gallery_cat_id', catId);
                    fd.append('csrf_token', csrf);
                    const url = form ? (form.getAttribute('action') || window.location.href) : window.location.href;
                    fetch(url + (url.includes('?') ? '&' : '?') + 'ajax=1', {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }).then(r => r.json()).then(d => {
                        if (d.reload) window.location.reload();
                        else if (d.error) alert(d.error);
                    }).catch(() => alert('Chyba siete.'));
                });
            });

            // Change Photo Category
            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('js-change-photo-category')) {
                    const photoId = e.target.dataset.photoId;
                    const newCatId = e.target.value;
                    const form = document.getElementById('mainSettingsForm');
                    const csrfInput = form ? form.querySelector('[name="csrf_token"]') : null;
                    const csrf = (document.querySelector('meta[name="csrf-token"]')?.content || '');
                    const fd = new FormData();
                    fd.append('action', 'update_gallery_photo_category');
                    fd.append('gallery_id', photoId);
                    fd.append('new_category_id', newCatId);
                    fd.append('csrf_token', csrf);
                    const url = form ? (form.getAttribute('action') || window.location.href) : window.location.href;
                    fetch(url + (url.includes('?') ? '&' : '?') + 'ajax=1', {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }).then(r => r.json()).then(d => {
                        if (d.reload) window.location.reload();
                        else if (d.error) alert(d.error);
                    }).catch(() => alert('Chyba siete.'));
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGalleryLogic);
    } else {
        initGalleryLogic();
    }
    window.addEventListener('lavdin:pageLoaded', initGalleryLogic);
})();
