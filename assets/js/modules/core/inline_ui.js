document.addEventListener('DOMContentLoaded', function () {
    const saveBar = document.getElementById('inlineEditBar');
    const saveBtn = document.getElementById('saveInlineChangesBtn');
    const cancelBtn = document.getElementById('cancelInlineChangesBtn');
    const changedData = {};

    let compId = saveBar ? saveBar.dataset.companyId : null;

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            location.reload();
        });
    }

    // Image Upload Logic - defined early so it can be used inside initLiveEditorFields
    const imageFileInput = document.getElementById('adminImageFileInput');
    let activeImageField = null;
    let activeImageEl = null;

    function uploadImage(field, targetEl) {
        activeImageField = field;
        activeImageEl = targetEl;
        if (imageFileInput) imageFileInput.click();
    }

    function initLiveEditorFields() {
        const editableElements = document.querySelectorAll('[data-editable-field]');

        editableElements.forEach(el => {
            if (el.dataset.liveEditorBound) return;
            el.dataset.liveEditorBound = 'true';

            el.addEventListener('input', function () {
                const field = this.getAttribute('data-editable-field');
                changedData[field] = this.textContent.trim();
                if (saveBar) saveBar.classList.add('active');
            });

            // Check for generic color picker
            if (el.hasAttribute('data-editable-color')) {
                const colorField = el.getAttribute('data-editable-color');

                const wrapper = document.createElement('div');
                wrapper.style.cssText = 'position: absolute; top: -15px; right: -15px; opacity: 0; transition: opacity 0.2s; z-index: 105;';
                wrapper.className = 'inline-color-picker-wrapper';

                const colorInput = document.createElement('input');
                colorInput.type = 'color';
                colorInput.title = 'Zmeniť farbu';
                colorInput.style.cssText = 'width: 28px; height: 28px; padding: 0; border: 2px solid white; border-radius: 50%; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,0.3); outline: none; -webkit-appearance: none; overflow: hidden;';
                // Extract rgb and convert to hex to set value properly
                const currentStyleColor = window.getComputedStyle(el).color;
                const rgb2hex = (rgb) => `#${rgb.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/)?.slice(1).map(n => parseInt(n, 10).toString(16).padStart(2, '0')).join('') || 'ffffff'}`;
                colorInput.value = rgb2hex(currentStyleColor);

                // Add custom style for color input internal pseudo-elements to make it circular
                const styleId = 'color-picker-styles';
                if (!document.getElementById(styleId)) {
                    const style = document.createElement('style');
                    style.id = styleId;
                    style.textContent = `
                        input[type="color"].inline-color-picker::-webkit-color-swatch-wrapper { padding: 0; }
                        input[type="color"].inline-color-picker::-webkit-color-swatch { border: none; border-radius: 50%; }
                        input[type="color"].inline-color-picker::-moz-color-swatch { border: none; border-radius: 50%; }
                    `;
                    document.head.appendChild(style);
                }
                colorInput.className = 'inline-color-picker';

                wrapper.appendChild(colorInput);

                // Setup hover logic
                el.addEventListener('mouseenter', () => wrapper.style.opacity = '1');
                el.addEventListener('mouseleave', () => wrapper.style.opacity = '0');
                wrapper.addEventListener('mouseenter', () => wrapper.style.opacity = '1');

                // Handle color changes
                colorInput.addEventListener('input', function () {
                    el.style.setProperty('color', this.value, 'important');
                });
                colorInput.addEventListener('change', function () {
                    el.style.setProperty('color', this.value, 'important');
                    changedData[colorField] = this.value;
                    if (saveBar) saveBar.classList.add('active');
                });

                // Ensure element is positioned
                if (window.getComputedStyle(el).position === 'static') {
                    el.style.position = 'relative';
                }
                el.appendChild(wrapper);
            }
        });

        // Custom Sections Edit Support
        const csEditableElements = document.querySelectorAll('[data-editable-cs-field]');
        csEditableElements.forEach(el => {
            if (el.dataset.csLiveEditorBound) return;
            el.dataset.csLiveEditorBound = 'true';

            let originalText = el.textContent.trim();
            el.addEventListener('blur', function () {
                const newText = this.textContent.trim();
                if (newText !== originalText) {
                    const field = this.getAttribute('data-editable-cs-field');
                    const sectionId = this.getAttribute('data-cs-id');

                    const formData = new FormData();
                    formData.append('action', 'update_custom_section_field');
                    formData.append('section_id', sectionId);
                    formData.append('field', field);
                    formData.append('value', newText);
                    if ((document.querySelector('meta[name="csrf-token"]')?.content || '')) formData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));

                    fetch('/api/company/custom-sections', {
                        method: 'POST',
                        body: formData
                    }).then(res => res.json()).then(data => {
                        if (data.success) {
                            originalText = newText;
                            // Visual flash to indicate success
                            el.style.transition = 'background-color 0.3s';
                            el.style.backgroundColor = 'rgba(40, 167, 69, 0.2)';
                            setTimeout(() => el.style.backgroundColor = '', 500);
                        }
                    }).catch(err => console.error('Failed to save section:', err));
                }
            });
        });

        // Custom Sections Add Support
        const addCsBtns = document.querySelectorAll('.js-live-add-custom-section');
        addCsBtns.forEach(btn => {
            if (btn.dataset.csBound) return;
            btn.dataset.csBound = 'true';
            btn.addEventListener('click', function () {
                const originalHtml = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin fa-2x"></i>';
                this.style.pointerEvents = 'none';

                const formData = new FormData();
                formData.append('action', 'add_custom_section');
                formData.append('section_title', 'Nová sekcia');
                formData.append('section_content', 'Zadajte text...');
                formData.append('section_is_active', '1');
                formData.append('section_sort_order', '0');
                if ((document.querySelector('meta[name="csrf-token"]')?.content || '')) formData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));

                fetch('/api/company/custom-sections', {
                    method: 'POST',
                    body: formData
                }).then(res => res.json()).then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Chyba: ' + (data.error || 'Neznáma chyba'));
                        this.innerHTML = originalHtml;
                        this.style.pointerEvents = 'auto';
                    }
                }).catch(err => {
                    alert('Chyba siete.');
                    this.innerHTML = originalHtml;
                    this.style.pointerEvents = 'auto';
                });
            });
        });

        // Custom Sections Delete Support
        const deleteCsBtns = document.querySelectorAll('.js-live-delete-custom-section');
        deleteCsBtns.forEach(btn => {
            if (btn.dataset.csBound) return;
            btn.dataset.csBound = 'true';
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (!confirm('Naozaj chcete vymazať túto sekciu?')) return;

                const originalHtml = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.style.pointerEvents = 'none';

                const sectionId = this.getAttribute('data-cs-id');
                const formData = new FormData();
                formData.append('action', 'delete_custom_section');
                formData.append('section_id', sectionId);
                if ((document.querySelector('meta[name="csrf-token"]')?.content || '')) formData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));

                fetch('/api/company/custom-sections', {
                    method: 'POST',
                    body: formData
                }).then(res => res.json()).then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert('Chyba: ' + (data.error || 'Neznáma chyba'));
                        this.innerHTML = originalHtml;
                        this.style.pointerEvents = 'auto';
                    }
                }).catch(err => {
                    alert('Chyba siete.');
                    this.innerHTML = originalHtml;
                    this.style.pointerEvents = 'auto';
                });
            });
        });

        // Wire up overlays on images (including hero-banner)
        ['hero-banner', 'about-image-primary', 'about-image-secondary', 'about-logo'].forEach(id => {
            const img = document.getElementById(id);
            if (!img || img.dataset.liveEditorBound) return;
            img.dataset.liveEditorBound = 'true';

            const field = img.getAttribute('data-image-field');
            const wrapper = img.closest('.position-relative') || img.parentElement;
            if (!wrapper) return;
            wrapper.style.position = 'relative';
            wrapper.classList.add('upload-parent');
            const overlay = document.createElement('div');
            overlay.className = 'img-upload-overlay';
            if (id === 'hero-banner') overlay.id = 'hero-banner-overlay';
            overlay.title = 'Zmeniť obrázok';
            overlay.innerHTML = '<i class="fas fa-camera upload-icon"></i>';
            overlay.addEventListener('click', () => uploadImage(field, img));
            wrapper.appendChild(overlay);
        });
    }

    initLiveEditorFields();
    window.addEventListener('lavdin:pageLoaded', initLiveEditorFields);

    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            const ORIGINAL_HTML = saveBtn.innerHTML;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Ukladám...';
            saveBtn.disabled = true;

            const formData = new FormData();
            for (const key in changedData) {
                formData.append(key, changedData[key]);
            }

            if (compId && compId !== "0") {
                formData.append('company_id', compId);
            }
            if ((document.querySelector('meta[name="csrf-token"]')?.content || '')) {
                formData.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));
            }

            fetch('/api/user/update-profile', {
                method: 'POST',
                body: formData
            })
                .then(async response => {
                    const isJson = response.headers.get('content-type')?.includes('application/json');
                    const data = isJson ? await response.json() : null;

                    if (!response.ok) {
                        if (response.status === 403) {
                            throw new Error('Prístup odmietnutý (CSRF token neplatný). Skúste obnoviť stránku.');
                        }
                        throw new Error(data?.error || await response.text() || 'Chyba servera');
                    }
                    return data;
                })
                .then(data => {
                    if (data && data.success) {
                        saveBtn.innerHTML = '<i class="fas fa-check me-2"></i>Uložené!';
                        setTimeout(() => {
                            if (saveBar) saveBar.classList.remove('active');
                            saveBtn.innerHTML = ORIGINAL_HTML;
                            saveBtn.disabled = false;
                            for (let key in changedData) delete changedData[key];
                        }, 2000);
                    } else {
                        throw new Error(data?.error || 'Neznáma chyba pri ukladaní');
                    }
                })
                .catch(error => {
                    console.error('Save Error:', error);
                    alert('Chyba pri ukladaní: ' + error.message);
                    saveBtn.innerHTML = ORIGINAL_HTML;
                    saveBtn.disabled = false;
                });
        });
    }

    // Toolbox Functionality
    const themeSwitcher = document.getElementById('themeSwitcherPreview');
    if (themeSwitcher) {
        themeSwitcher.addEventListener('change', function () {
            const newTheme = this.value;
            const fd = new FormData();
            fd.append('theme_layout', newTheme);
            if (compId && compId !== "0") {
                fd.append('company_id', compId);
            }
            if ((document.querySelector('meta[name="csrf-token"]')?.content || '')) fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || ''));

            const overlay = document.createElement('div');
            overlay.style.cssText = 'position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.6);z-index:999999;display:flex;align-items:center;justify-content:center;color:white;backdrop-filter:blur(8px);';
            overlay.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-3x mb-3"></i><h4>Aplikujem tému...</h4></div>';
            document.body.appendChild(overlay);

            fetch('/api/user/update-profile', {
                method: 'POST',
                body: fd
            })
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        const loadingText = overlay.querySelector('h4');
                        if (loadingText) loadingText.innerText = "Inicializujem prostredie...";
                        
                        fetch(window.location.href)
                            .then(res => res.text())
                            .then(html => {
                                const parser = new DOMParser();
                                const doc = parser.parseFromString(html, 'text/html');
                                
                                // Replace main content depending on what's available
                                const newMain = doc.querySelector('main') || doc.body;
                                const currentMain = document.querySelector('main') || document.body;
                                
                                if (doc.body) {
                                    document.body.innerHTML = doc.body.innerHTML;
                                }
                                
                                // Re-initialize Lavdin UI Core to trigger animations (.reveal-up)
                                if (window.LavdinUICore && typeof window.LavdinUICore.initAll === 'function') {
                                    window.LavdinUICore.initAll();
                                }
                                if (window.LavdinTheme && typeof window.LavdinTheme.init === 'function') {
                                    window.LavdinTheme.init();
                                }
                                
                                // Fallback for reveal-up elements
                                setTimeout(() => {
                                    document.querySelectorAll('.reveal-up:not(.active)').forEach(el => {
                                        el.classList.add('active');
                                    });
                                    overlay.style.transition = "opacity 0.4s ease";
                                    overlay.style.opacity = "0";
                                    setTimeout(() => overlay.remove(), 400);
                                }, 300);
                            })
                            .catch(err => {
                                console.error("Dynamic reload failed:", err);
                                location.reload(); // Fallback
                            });
                    }
                    else {
                        alert('Chyba pri zmene témy.');
                        overlay.remove();
                    }
                })
                .catch(() => {
                    alert('Chyba spojenia.');
                    overlay.remove();
                });
        });
    }

    const settingsBtn = document.getElementById('settingsBtn');
    const quickMenu = document.getElementById('quickSettingsMenu');
    if (settingsBtn && quickMenu) {
        settingsBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            quickMenu.classList.toggle('active');
        });
        document.addEventListener('click', () => {
            quickMenu.classList.remove('active');
        });
        quickMenu.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    }

    if (imageFileInput) {
        imageFileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file || !activeImageField) return;

            const toast = document.createElement('div');
            toast.style.cssText = 'position:fixed;bottom:100px;left:50%;transform:translateX(-50%);background:rgba(30,41,59,0.9);color:#fff;padding:10px 20px;border-radius:3px;font-size:0.85rem;z-index:9999999;backdrop-filter:blur(8px);';
            toast.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Nahrávam obrázok...';
            document.body.appendChild(toast);

            const fd = new FormData();
            fd.append('image', file);
            fd.append('field', activeImageField);
            if (compId && compId !== "0") {
                fd.append('company_id', compId);
            }
            fd.append('csrf_token', (document.querySelector('meta[name="csrf-token"]')?.content || '') || '');

            fetch('/api/user/upload-profile-image', {
                method: 'POST',
                body: fd,
                credentials: 'include'
            })
                .then(r => r.json())
                .then(data => {
                    toast.remove();
                    if (data.success) {
                        const path = data.data && data.data.path ? data.data.path : null;
                        if (path) {
                            const ts = '?t=' + Date.now();
                            if (activeImageEl && activeImageEl.tagName === 'IMG') {
                                activeImageEl.src = path + ts;
                            } else if (activeImageField === 'banner_image') {
                                const heroBannerImg = document.getElementById('hero-banner');
                                if (heroBannerImg) {
                                    heroBannerImg.src = path + ts;
                                }
                                // Legacy CSS background fallback for older themes
                                const heroV2 = document.querySelector('.hero-v2');
                                const heroBasic = document.querySelector('.tenant-hero');
                                if (heroV2 || heroBasic) {
                                    const styleId = 'hero-bg-override';
                                    let styleTag = document.getElementById(styleId);
                                    if (!styleTag) {
                                        styleTag = document.createElement('style');
                                        styleTag.id = styleId;
                                        document.head.appendChild(styleTag);
                                    }
                                    styleTag.textContent = '.hero-v2 { background-image: url("' + path + ts + '") !important; } .tenant-hero::before { background-image: linear-gradient(135deg, rgba(15,23,42,0.9), rgba(30,27,75,0.7)), url("' + path + ts + '") !important; }';
                                }
                            }
                        }
                        const ok = document.createElement('div');
                        ok.style.cssText = 'position:fixed;bottom:100px;left:50%;transform:translateX(-50%);background:rgba(5,150,105,0.9);color:#fff;padding:10px 20px;border-radius:3px;font-size:0.85rem;z-index:9999999;backdrop-filter:blur(8px);';
                        ok.innerHTML = '<i class="fas fa-check me-2"></i>Obrázok bol uložený!';
                        document.body.appendChild(ok);
                        setTimeout(() => ok.remove(), 2500);
                    } else {
                        alert('Chyba: ' + (data.error || 'Nahratie zlyhalo.'));
                    }
                    imageFileInput.value = '';
                    activeImageField = null;
                    activeImageEl = null;
                })
                .catch(() => {
                    toast.remove();
                    alert('Chyba spojenia pri nahrávaní obrázka.');
                    imageFileInput.value = '';
                });
        });
    }

    // Wire up banner button
    const bannerBtn = document.getElementById('bannerUploadBtn');
    if (bannerBtn) {
        bannerBtn.addEventListener('click', () => uploadImage('banner_image', null));
    }
});
