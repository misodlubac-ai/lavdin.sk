            (function () {
                if (window._globalCropperInitialized) return;
                window._globalCropperInitialized = true;

                let globalCropperInstance = null;
                let globalCropperTargetInput = null;
                let globalCropperFile = null;
                let isInternalCropperEvent = false;

                let bsModal = null;

                function getModalEl() {
                    return document.getElementById('globalCropperModal');
                }

                function openModal() {
                    const modalEl = getModalEl();
                    if (!modalEl) return;
                    try {
                        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                            if (!bsModal || bsModal._element !== modalEl) {
                                bsModal = new bootstrap.Modal(modalEl);
                            }
                            bsModal.show();
                        } else {
                            modalEl.classList.add('manual-show');
                            document.body.classList.add('modal-open');
                        }
                    } catch (e) {
                        modalEl.classList.add('manual-show');
                        document.body.classList.add('modal-open');
                    }
                }

                function closeModal() {
                    const modalEl = getModalEl();
                    if (!modalEl) return;
                    if (bsModal) {
                        bsModal.hide();
                    } else {
                        modalEl.classList.remove('manual-show');
                        if (document.querySelectorAll('.modal.show, .manual-show').length === 0) {
                            document.body.classList.remove('modal-open');
                            document.body.style.overflow = '';
                            document.body.style.paddingRight = '';
                            document.documentElement.style.overflow = '';
                        }
                    }
                }

                const modalEl = getModalEl();
                if (modalEl) {
                    modalEl.addEventListener('hidden.bs.modal', function () {
                        if (document.querySelectorAll('.modal.show').length > 0) {
                            document.body.classList.add('modal-open');
                        }
                    });
                }

                // Intercept change events globally on the capture phase
                document.addEventListener('change', function (e) {
                    if (isInternalCropperEvent) return;

                    const target = e.target;

                    // Ratio Dropdown Change
                    if (target && target.id === 'globalCropperRatio') {
                        if (globalCropperInstance) {
                            globalCropperInstance.setAspectRatio(parseFloat(target.value));
                        }
                        return;
                    }

                    // File Input Change
                    if (target && target.tagName === 'INPUT' && target.type === 'file') {
                        if (target.multiple && target.files && target.files.length > 1) return;
                        if (target.classList.contains('no-crop')) return;
                        if (target.id === 'file-input' && window.location.pathname.includes('fotoditor')) return;

                        const file = target.files && target.files[0];
                        if (file && file.type.startsWith('image/')) {
                            e.stopPropagation();
                            e.preventDefault();

                            globalCropperTargetInput = target;
                            globalCropperFile = file;

                            const reader = new FileReader();
                            reader.onload = function (re) {
                                const imgEl = document.getElementById('globalCropperImage');
                                if (!imgEl) return;

                                if (globalCropperInstance) {
                                    globalCropperInstance.destroy();
                                    globalCropperInstance = null;
                                }

                                imgEl.src = re.target.result;
                                imgEl.style.display = 'block';

                                openModal();

                                setTimeout(() => {
                                    let initialRatio = NaN;
                                    const identifier = (target.id + ' ' + target.name + ' ' + target.className).toLowerCase();

                                    if (identifier.includes('avatar') || identifier.includes('profile')) {
                                        initialRatio = 1;
                                        document.getElementById('globalCropperRatio').value = "1";
                                    } else if (identifier.includes('banner') || identifier.includes('header') || identifier.includes('cover')) {
                                        initialRatio = 16 / 9;
                                        document.getElementById('globalCropperRatio').value = "1.7777777777777777";
                                    } else if (identifier.includes('service') || identifier.includes('sluzb')) {
                                        initialRatio = 4 / 3;
                                        document.getElementById('globalCropperRatio').value = "1.3333333333333333";
                                    } else {
                                        document.getElementById('globalCropperRatio').value = "NaN";
                                    }

                                    globalCropperInstance = new Cropper(imgEl, {
                                        aspectRatio: initialRatio,
                                        viewMode: 1,
                                        autoCropArea: 1,
                                        responsive: true,
                                        restore: false,
                                        guides: true,
                                        center: true,
                                        highlight: false,
                                        cropBoxMovable: true,
                                        cropBoxResizable: true,
                                        toggleDragModeOnDblclick: false,
                                        background: false
                                    });
                                }, 250);
                            };
                            reader.readAsDataURL(file);
                        }
                    }
                }, true);

                function resumeOriginalFlow(fileToUse) {
                    if (!globalCropperTargetInput) return;
                    const targetInput = globalCropperTargetInput;

                    if (fileToUse) {
                        try {
                            const dt = new DataTransfer();
                            dt.items.add(fileToUse);
                            targetInput.files = dt.files;
                        } catch (err) {
                            console.error("DataTransfer error", err);
                        }
                    } else {
                        targetInput.value = '';
                    }

                    closeModal();

                    if (globalCropperInstance) {
                        globalCropperInstance.destroy();
                        globalCropperInstance = null;
                    }
                    globalCropperTargetInput = null;
                    globalCropperFile = null;

                    if (fileToUse) {
                        isInternalCropperEvent = true;
                        const event = new Event('change', { bubbles: true, cancelable: true });
                        targetInput.dispatchEvent(event);
                        if (typeof jQuery !== 'undefined') {
                            jQuery(targetInput).trigger('change');
                        }
                        isInternalCropperEvent = false;
                    }
                }

                // Global Click Listeners for Buttons
                document.addEventListener('click', function (e) {
                    const target = e.target;

                    if (target.closest('#globalCropperSaveBtn')) {
                        const btn = target.closest('#globalCropperSaveBtn');
                        if (!globalCropperInstance || btn.disabled) return;
                        const originalText = btn.innerHTML;
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Spracovávam...';
                        btn.disabled = true;

                        globalCropperInstance.getCroppedCanvas({
                            maxWidth: 2500,
                            maxHeight: 2500,
                            fillColor: '#fff',
                            imageSmoothingEnabled: true,
                            imageSmoothingQuality: 'high',
                        }).toBlob(function (blob) {
                            btn.innerHTML = originalText;
                            btn.disabled = false;
                            const fileName = globalCropperFile.name;
                            const fileType = globalCropperFile.type || 'image/jpeg';
                            const croppedFile = new File([blob], fileName, { type: fileType });
                            resumeOriginalFlow(croppedFile);
                        }, globalCropperFile.type || 'image/jpeg', 0.9);
                    }
                    else if (target.closest('#globalCropperSkipBtn')) {
                        resumeOriginalFlow(globalCropperFile);
                    }
                    else if (target.closest('#globalCropperCancelBtn') || target.closest('#globalCropperCancelHeader')) {
                        resumeOriginalFlow(null);
                    }
                });
            })();
